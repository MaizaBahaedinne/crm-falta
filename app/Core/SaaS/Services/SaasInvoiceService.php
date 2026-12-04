<?php

declare(strict_types=1);

namespace App\Core\SaaS\Services;

use App\Core\SaaS\Models\SaasInvoice;
use App\Core\SaaS\Models\TenantSubscription;
use App\Core\Shared\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Factures de la plateforme : numérotation continue par année
 * (FS-AAAA-NNNN), montants en bcmath (jamais de float).
 */
class SaasInvoiceService
{
    /**
     * Émet la facture d'une période d'abonnement (idempotent : une seule
     * facture par abonnement et début de période).
     */
    public function issueFor(TenantSubscription $subscription, CarbonInterface $periodStart, CarbonInterface $periodEnd): ?SaasInvoice
    {
        if (bccomp($subscription->price, '0', 3) <= 0) {
            return null;
        }

        $issued = false;

        $invoice = DB::transaction(function () use ($subscription, $periodStart, $periodEnd, &$issued): SaasInvoice {
            $existing = SaasInvoice::query()
                ->where('subscription_id', $subscription->id)
                ->whereDate('period_start', $periodStart->toDateString())
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $amount = Money::of($subscription->price);
            // Money::of valide la configuration (exception si non numérique).
            $taxRate = Money::of(config('saas.tax_rate'), 2);
            $taxAmount = bcdiv(bcmul($amount, $taxRate, 5), '100', 3);
            $stamp = Money::of(config('saas.stamp_duty'));

            $issued = true;

            return SaasInvoice::query()->create([
                'tenant_id' => $subscription->tenant_id,
                'subscription_id' => $subscription->id,
                'number' => $this->nextNumber(),
                'plan_name' => $subscription->plan->name ?? 'Abonnement',
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'amount' => $amount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'stamp_duty' => $stamp,
                'total' => bcadd(bcadd($amount, $taxAmount, 3), $stamp, 3),
                'currency' => $subscription->currency,
                'status' => SaasInvoice::STATUS_ISSUED,
                'issued_at' => today()->toDateString(),
                'due_at' => today()->addDays((int) config('saas.payment_terms_days'))->toDateString(),
            ]);
        });

        if ($issued) {
            app(BillingNotifications::class)->toOwners(
                $subscription->tenant,
                "Nouvelle facture d'abonnement {$invoice->number}",
                "{$invoice->total} {$invoice->currency} TTC · échéance le ".$invoice->due_at->format('d/m/Y'),
            );
        }

        return $invoice;
    }

    private function nextNumber(): string
    {
        $prefix = config('saas.invoice_prefix').'-'.now()->year.'-';

        $last = SaasInvoice::query()
            ->where('number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('number')
            ->value('number');

        $sequence = $last === null ? 1 : ((int) substr((string) $last, strlen($prefix))) + 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
