<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Events\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+1 week', '+4 months');

        return [
            'reference' => 'EV-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'title' => 'Team Building '.fake()->company(),
            'event_type' => fake()->randomElement(['Team Building', 'Séminaire', 'Soirée d\'entreprise']),
            'starts_at' => $start,
            'ends_at' => (clone $start)->modify('+6 hours'),
            'city' => fake()->randomElement(['Tunis', 'Sousse', 'Sfax', 'La Soukra']),
            'governorate' => fake()->randomElement(['Tunis', 'Sousse', 'Sfax', 'Ariana']),
            'expected_participants' => fake()->numberBetween(20, 800),
            'estimated_budget' => (string) fake()->numberBetween(10000, 150000).'.000',
        ];
    }
}
