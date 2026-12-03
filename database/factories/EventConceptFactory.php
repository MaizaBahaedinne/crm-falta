<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Events\Models\EventConcept;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EventConcept>
 */
class EventConceptFactory extends Factory
{
    protected $model = EventConcept::class;

    public function definition(): array
    {
        $name = fake()->unique()->word().' '.fake()->word();

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'duration_minutes' => fake()->randomElement([120, 180, 240, 480]),
            'capacity_min' => 20,
            'capacity_max' => 800,
            'base_cost' => '1500.000',
            'suggested_price' => '3000.000',
            'required_staff' => fake()->numberBetween(2, 12),
            'is_active' => true,
        ];
    }
}
