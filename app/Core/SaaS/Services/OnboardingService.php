<?php

declare(strict_types=1);

namespace App\Core\SaaS\Services;

use App\Core\SaaS\Models\Plan;
use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantService;
use App\Models\User;

/**
 * Création d'une agence en libre-service (inscription ou première
 * connexion sans agence) : tenant + rôles + essai du plan d'inscription.
 */
class OnboardingService
{
    public function __construct(
        private readonly TenantService $tenants,
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function createAgency(User $owner, string $name): Tenant
    {
        $tenant = $this->tenants->createTenant($name, $owner);

        $plan = Plan::query()
            ->where('slug', config('saas.signup_plan'))
            ->where('is_active', true)
            ->first();

        if ($plan !== null) {
            $this->subscriptions->subscribe($tenant, $plan, $plan->trial_days, 'signup');
        }

        return $tenant;
    }
}
