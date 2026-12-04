<?php

declare(strict_types=1);

namespace App\Core\SaaS\Services;

use App\Core\SaaS\Enums\Feature;
use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Exceptions\QuotaExceededException;
use App\Core\SaaS\Models\Plan;
use App\Core\SaaS\Models\TenantSubscription;
use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantContext;
use Closure;

/**
 * Droits commerciaux d'une agence : modules inclus et quotas de son plan.
 *
 * Agence sans abonnement (historique, ex. l'agence fondatrice) : accès
 * complet et aucun quota, sauf l'IA plafonnée par défaut (coût réel).
 *
 * Les modules métier déclarent eux-mêmes le calcul de leur consommation
 * (registerUsage) : le Core ne dépend jamais des modules.
 */
class Entitlements
{
    /** @var array<string, Closure(Tenant): int> */
    private array $counters = [];

    /** @var array<int, TenantSubscription|null> */
    private array $subscriptions = [];

    public function __construct(private readonly TenantContext $context) {}

    /**
     * @param  Closure(Tenant): int  $counter
     */
    public function registerUsage(Quota $quota, Closure $counter): void
    {
        $this->counters[$quota->value] = $counter;
    }

    public function subscription(?Tenant $tenant = null): ?TenantSubscription
    {
        $tenant ??= $this->context->tenantOrNull();

        if ($tenant === null) {
            return null;
        }

        if (! array_key_exists($tenant->id, $this->subscriptions)) {
            $this->subscriptions[$tenant->id] = $tenant->currentSubscription()?->loadMissing('plan');
        }

        return $this->subscriptions[$tenant->id];
    }

    public function plan(?Tenant $tenant = null): ?Plan
    {
        return $this->subscription($tenant)?->plan;
    }

    /** À appeler après un changement d'abonnement dans la même requête. */
    public function flush(): void
    {
        $this->subscriptions = [];
    }

    public function hasFeature(Feature $feature, ?Tenant $tenant = null): bool
    {
        $plan = $this->plan($tenant);

        return $plan === null || $plan->hasFeature($feature);
    }

    /**
     * Modules actifs, pour l'interface.
     *
     * @return list<string>
     */
    public function features(?Tenant $tenant = null): array
    {
        return array_values(array_map(
            fn (Feature $f): string => $f->value,
            array_filter(Feature::cases(), fn (Feature $f): bool => $this->hasFeature($f, $tenant)),
        ));
    }

    /** null = illimité. */
    public function limit(Quota $quota, ?Tenant $tenant = null): ?int
    {
        $plan = $this->plan($tenant);

        if ($plan === null) {
            return $quota === Quota::AiRequestsPerDay
                ? (int) config('saas.default_ai_requests_per_day')
                : null;
        }

        return $plan->limit($quota);
    }

    public function usage(Quota $quota, ?Tenant $tenant = null): int
    {
        $tenant ??= $this->context->tenant();

        if ($quota === Quota::Users) {
            return $tenant->users()->count();
        }

        $counter = $this->counters[$quota->value] ?? null;

        return $counter === null ? 0 : $counter($tenant);
    }

    /**
     * Vérifie qu'il reste au moins $amount unités sur le quota.
     *
     * @throws QuotaExceededException
     */
    public function ensureAvailable(Quota $quota, int $amount = 1, ?Tenant $tenant = null): void
    {
        $tenant ??= $this->context->tenant();
        $limit = $this->limit($quota, $tenant);

        if ($limit === null) {
            return;
        }

        if ($this->usage($quota, $tenant) + $amount > $limit) {
            throw new QuotaExceededException($quota, $limit, $this->plan($tenant)?->name);
        }
    }

    /**
     * Consommation de chaque quota, pour l'interface.
     *
     * @return list<array{key: string, label: string, limit: int|null, used: int}>
     */
    public function quotas(?Tenant $tenant = null): array
    {
        $tenant ??= $this->context->tenant();

        return array_map(fn (Quota $q): array => [
            'key' => $q->value,
            'label' => $q->label(),
            'limit' => $this->limit($q, $tenant),
            'used' => $this->usage($q, $tenant),
        ], Quota::cases());
    }
}
