<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Core\SaaS\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        $name = fake()->unique()->word().' '.fake()->word();

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'price' => (string) fake()->randomElement(['0.000', '99.000', '299.000']),
            'currency' => 'TND',
            'limits' => ['users' => 10, 'events_per_month' => 20, 'ai_requests_per_day' => 10, 'emails_per_month' => 1000],
            'features' => ['finance', 'marketing', 'automation', 'ai'],
            'trial_days' => 0,
            'is_active' => true,
        ];
    }
}
