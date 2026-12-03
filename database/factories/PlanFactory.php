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
            'limits' => ['users' => 10, 'events_per_month' => 20],
            'is_active' => true,
        ];
    }
}
