<?php

declare(strict_types=1);

namespace App\Core\SaaS\Services;

use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Enums\SubscriptionStatus;
use App\Core\SaaS\Models\Plan;
use App\Core\SaaS\Models\SaasInvoice;
use App\Core\SaaS\Models\TenantSubscription;
use App\Core\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cycle de vie des abonnements (CDC §21-22, phase 8) :
 * souscription / changement de plan, essai, renouvellement mensuel avec
 * facture, retard de paiement, résiliation et repli sur le plan gratuit.
 * Toute opération est journalisée (journal « saas »).
 */
class SubscriptionService
{
    public function __construct(
        private readonly SaasInvoiceService $invoices,
        private readonly Entitlements $entitlements,
    ) {}

    /**
     * Démarre un abonnement et clôt l'éventuel abonnement en cours.
     * Avec essai : aucune facture avant la fin de l'essai. Sans essai :
     * période d'un mois facturée immédiatement (plans payants).
     */
    public function subscribe(Tenant $tenant, Plan $plan, int $trialDays = 0, string $reason = 'subscribe'): TenantSubscription
    {
        $subscription = DB::transaction(function () use ($tenant, $plan, $trialDays): TenantSubscription {
            $current = $tenant->currentSubscription();
            $current?->update(['status' => SubscriptionStatus::Expired, 'ends_at' => now()]);

            $start = now();
            $trial = $trialDays > 0;
            $end = $trial ? $start->copy()->addDays($trialDays) : $start->copy()->addMonthNoOverflow();

            $subscription = $tenant->subscriptions()->create([
                'plan_id' => $plan->id,
                'status' => $trial ? SubscriptionStatus::Trialing : SubscriptionStatus::Active,
                'price' => $plan->price,
                'currency' => $plan->currency,
                'starts_at' => $start,
                'trial_ends_at' => $trial ? $end : null,
                'current_period_start' => $start,
                'current_period_end' => $end,
            ]);

            if (! $trial) {
                $this->invoices->issueFor($subscription->setRelation('plan', $plan), $start, $end);
            }

            return $subscription;
        });

        $this->entitlements->flush();

        activity('saas')
            ->performedOn($tenant)
            ->causedBy(auth()->user())
            ->event($reason)
            ->withProperties(['plan' => $plan->slug, 'trial_days' => $trialDays])
            ->log("Abonnement {$plan->name}".($trialDays > 0 ? " (essai {$trialDays} j)" : ''));

        return $subscription;
    }

    /**
     * Changement de plan (agence ou Super Admin) : immédiat, sans prorata.
     * Refusé si l'agence dépasse déjà la limite d'utilisateurs du plan visé.
     */
    public function changePlan(Tenant $tenant, Plan $plan, int $trialDays = 0): TenantSubscription
    {
        if (! $plan->is_active) {
            throw ValidationException::withMessages(['plan_id' => 'Ce plan n\'est plus commercialisé.']);
        }

        $current = $tenant->currentSubscription();

        if ($current !== null && $current->plan_id === $plan->id && $trialDays === 0 && ! $current->isTrialing()) {
            throw ValidationException::withMessages(['plan_id' => 'L\'agence est déjà sur ce plan.']);
        }

        $limit = $plan->limit(Quota::Users);
        $users = $tenant->users()->count();

        if ($limit !== null && $users > $limit) {
            throw ValidationException::withMessages([
                'plan_id' => "Le plan {$plan->name} est limité à {$limit} utilisateurs ; l'agence en compte {$users}. Retirez d'abord des membres.",
            ]);
        }

        return $this->subscribe($tenant, $plan, $trialDays, 'plan_changed');
    }

    public function extendTrial(TenantSubscription $subscription, int $days): void
    {
        if (! $subscription->isTrialing() || $subscription->trial_ends_at === null) {
            throw ValidationException::withMessages(['days' => 'Seul un essai en cours peut être prolongé.']);
        }

        $end = $subscription->trial_ends_at->copy()->addDays($days);
        $subscription->update(['trial_ends_at' => $end, 'current_period_end' => $end]);

        $this->log($subscription, 'trial_extended', "Essai prolongé de {$days} j");
    }

    /** Résiliation à la fin de la période en cours. */
    public function cancel(TenantSubscription $subscription): void
    {
        $subscription->update([
            'status' => SubscriptionStatus::Cancelled,
            'cancel_at_period_end' => true,
            'cancelled_at' => now(),
        ]);

        $this->log($subscription, 'cancelled', 'Abonnement résilié (fin de période)');
    }

    public function markInvoicePaid(SaasInvoice $invoice, string $paidAt, ?string $method, ?string $reference): void
    {
        $invoice->update([
            'status' => SaasInvoice::STATUS_PAID,
            'paid_at' => $paidAt,
            'payment_method' => $method,
            'payment_reference' => $reference,
        ]);

        $this->refreshPaymentStatus($invoice->subscription);

        app(BillingNotifications::class)->toOwners($invoice->tenant, "Paiement de la facture {$invoice->number} reçu", 'Merci !', 'success');
    }

    public function voidInvoice(SaasInvoice $invoice): void
    {
        $invoice->update(['status' => SaasInvoice::STATUS_VOID]);

        $this->refreshPaymentStatus($invoice->subscription);
    }

    /**
     * Tâche quotidienne (saas:billing) : fins d'essai, renouvellements,
     * résiliations échues, retards de paiement.
     *
     * @return array{trials_ended: int, renewed: int, expired: int, past_due: int}
     */
    public function runBilling(): array
    {
        $stats = ['trials_ended' => 0, 'renewed' => 0, 'expired' => 0, 'past_due' => 0];

        // Essais terminés : repli sur le plan gratuit (pas de facturation
        // sans accord explicite ; l'agence peut passer au plan payant).
        TenantSubscription::query()
            ->with(['tenant', 'plan'])
            ->where('status', SubscriptionStatus::Trialing)
            ->where('trial_ends_at', '<=', now())
            ->each(function (TenantSubscription $subscription) use (&$stats): void {
                $this->fallback($subscription, 'trial_ended');
                $stats['trials_ended']++;
            });

        // Rappel 3 jours avant la fin d'un essai.
        TenantSubscription::query()
            ->with(['tenant', 'plan'])
            ->where('status', SubscriptionStatus::Trialing)
            ->whereDate('trial_ends_at', today()->addDays(3))
            ->each(fn (TenantSubscription $subscription) => app(BillingNotifications::class)->toOwners(
                $subscription->tenant,
                "Votre essai {$subscription->plan?->name} se termine le ".$subscription->trial_ends_at?->format('d/m/Y'),
                'Choisissez votre plan pour conserver tous les modules.',
                'warning',
            ));

        // Résiliations arrivées à échéance.
        TenantSubscription::query()
            ->with(['tenant', 'plan'])
            ->where('status', SubscriptionStatus::Cancelled)
            ->where('current_period_end', '<=', now())
            ->each(function (TenantSubscription $subscription) use (&$stats): void {
                $this->fallback($subscription, 'cancellation_effective');
                $stats['expired']++;
            });

        // Renouvellements mensuels (rattrapage si le planificateur a manqué
        // des jours : une facture par période écoulée, 12 au maximum).
        TenantSubscription::query()
            ->with('plan')
            ->whereIn('status', [SubscriptionStatus::Active, SubscriptionStatus::PastDue])
            ->where('current_period_end', '<=', now())
            ->each(function (TenantSubscription $subscription) use (&$stats): void {
                for ($i = 0; $i < 12 && $subscription->current_period_end?->lte(now()); $i++) {
                    $start = $subscription->current_period_end->copy();
                    $end = $start->copy()->addMonthNoOverflow();
                    $subscription->update(['current_period_start' => $start, 'current_period_end' => $end]);
                    $this->invoices->issueFor($subscription, $start, $end);
                    $stats['renewed']++;
                }
            });

        // Retards de paiement.
        TenantSubscription::query()
            ->with('invoices')
            ->whereIn('status', [SubscriptionStatus::Active, SubscriptionStatus::PastDue])
            ->each(function (TenantSubscription $subscription) use (&$stats): void {
                if ($this->refreshPaymentStatus($subscription) === SubscriptionStatus::PastDue) {
                    $stats['past_due']++;
                }
            });

        $this->entitlements->flush();

        return $stats;
    }

    private function fallback(TenantSubscription $subscription, string $reason): void
    {
        $tenant = $subscription->tenant;
        $fallback = Plan::query()
            ->where('slug', config('saas.fallback_plan'))
            ->where('is_active', true)
            ->first();

        if ($tenant === null) {
            return;
        }

        if ($fallback === null) {
            $subscription->update(['status' => SubscriptionStatus::Expired, 'ends_at' => now()]);
            $this->log($subscription, $reason, 'Abonnement terminé');

            return;
        }

        $this->subscribe($tenant, $fallback, 0, $reason);

        app(BillingNotifications::class)->toOwners(
            $tenant,
            $reason === 'trial_ended' ? 'Votre période d\'essai est terminée' : 'Votre abonnement a pris fin',
            "Votre agence est passée sur le plan {$fallback->name}.",
            'warning',
        );
    }

    /**
     * Passe l'abonnement en retard s'il a une facture échue impayée, ou
     * le rétablit sinon.
     */
    private function refreshPaymentStatus(?TenantSubscription $subscription): ?SubscriptionStatus
    {
        if ($subscription === null || ! in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::PastDue], true)) {
            return $subscription?->status;
        }

        $overdue = $subscription->invoices()
            ->where('status', SaasInvoice::STATUS_ISSUED)
            ->whereDate('due_at', '<', today())
            ->exists();

        $status = $overdue ? SubscriptionStatus::PastDue : SubscriptionStatus::Active;

        if ($subscription->status !== $status) {
            $subscription->update(['status' => $status]);
            $this->log($subscription, $overdue ? 'past_due' : 'payment_regularized', $overdue ? 'Paiement en retard' : 'Paiement régularisé');

            if ($overdue) {
                app(BillingNotifications::class)->toOwners($subscription->tenant, 'Facture d\'abonnement en retard', 'Réglez la facture échue pour éviter une suspension.', 'danger');
            }
        }

        return $status;
    }

    private function log(TenantSubscription $subscription, string $event, string $description): void
    {
        $tenant = $subscription->tenant;

        if ($tenant === null) {
            return;
        }

        activity('saas')
            ->performedOn($tenant)
            ->causedBy(auth()->user())
            ->event($event)
            ->withProperties(['subscription_id' => $subscription->id])
            ->log($description);
    }
}
