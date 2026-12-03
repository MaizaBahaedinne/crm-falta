<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\CRM\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'company' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'event_type' => fake()->randomElement(['Team Building', 'Séminaire', 'Soirée d\'entreprise']),
            'desired_date' => fake()->dateTimeBetween('+1 week', '+6 months'),
            'city' => fake()->randomElement(['Tunis', 'Sousse', 'Sfax']),
            'participants' => fake()->numberBetween(20, 800),
            'budget_estimate' => (string) fake()->numberBetween(5000, 80000).'.000',
            'status' => Lead::STATUS_NEW,
        ];
    }
}
