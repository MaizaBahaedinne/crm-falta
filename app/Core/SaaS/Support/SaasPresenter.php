<?php

declare(strict_types=1);

namespace App\Core\SaaS\Support;

use App\Core\SaaS\Enums\Feature;
use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Models\Plan;
use App\Core\SaaS\Models\SaasInvoice;
use App\Core\SaaS\Models\TenantSubscription;

/**
 * Sérialisation des objets SaaS pour l'interface (agence et Super Admin).
 */
final class SaasPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function plan(Plan $plan): array
    {
        return [
            'id' => $plan->id,
            'name' => $plan->name,
            'slug' => $plan->slug,
            'description' => $plan->description,
            'price' => (string) $plan->price,
            'currency' => $plan->currency,
            'trial_days' => $plan->trial_days,
            'sort_order' => $plan->sort_order,
            'is_active' => $plan->is_active,
            'features' => $plan->features ?? [],
            'limits' => collect(Quota::cases())
                ->mapWithKeys(fn (Quota $q): array => [$q->value => $plan->limit($q)])
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function subscription(?TenantSubscription $subscription): ?array
    {
        if ($subscription === null) {
            return null;
        }

        return [
            'id' => $subscription->id,
            'plan' => $subscription->plan ? self::plan($subscription->plan) : null,
            'status' => $subscription->status->value,
            'status_label' => $subscription->status->label(),
            'price' => (string) $subscription->price,
            'currency' => $subscription->currency,
            'starts_at' => $subscription->starts_at->toDateString(),
            'ends_at' => $subscription->ends_at?->toDateString(),
            'trial_ends_at' => $subscription->trial_ends_at?->toDateString(),
            'current_period_end' => $subscription->current_period_end?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function invoice(SaasInvoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'tenant' => $invoice->relationLoaded('tenant') ? $invoice->tenant?->name : null,
            'tenant_id' => $invoice->tenant_id,
            'plan_name' => $invoice->plan_name,
            'period' => $invoice->period_start->format('d/m/Y').' → '.$invoice->period_end->format('d/m/Y'),
            'amount' => (string) $invoice->amount,
            'total' => (string) $invoice->total,
            'currency' => $invoice->currency,
            'status' => $invoice->status,
            'status_label' => $invoice->statusLabel(),
            'is_overdue' => $invoice->isOverdue(),
            'issued_at' => $invoice->issued_at->format('d/m/Y'),
            'due_at' => $invoice->due_at->format('d/m/Y'),
            'paid_at' => $invoice->paid_at?->format('d/m/Y'),
            'payment_method' => $invoice->payment_method,
            'payment_reference' => $invoice->payment_reference,
        ];
    }

    /**
     * Catalogue des modules et quotas, pour les formulaires.
     *
     * @return array{features: list<array{value: string, label: string}>, quotas: list<array{value: string, label: string}>}
     */
    public static function catalog(): array
    {
        return [
            'features' => array_map(fn (Feature $f): array => ['value' => $f->value, 'label' => $f->label()], Feature::cases()),
            'quotas' => array_map(fn (Quota $q): array => ['value' => $q->value, 'label' => $q->label()], Quota::cases()),
        ];
    }
}
