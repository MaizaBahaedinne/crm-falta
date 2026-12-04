<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Core\SaaS\Enums\SubscriptionStatus;
use App\Core\SaaS\Models\Plan;
use App\Core\SaaS\Models\TenantSubscription;
use App\Core\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantSubscription>
 */
class TenantSubscriptionFactory extends Factory
{
    protected $model = TenantSubscription::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'plan_id' => Plan::factory(),
            'status' => SubscriptionStatus::Active,
            'price' => '0.000',
            'currency' => 'TND',
            'starts_at' => now(),
            'ends_at' => null,
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ];
    }
}
