<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\CRM\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return [
            'type' => Client::TYPE_COMPANY,
            'name' => fake()->company(),
            'trade_name' => null,
            'tax_id' => fake()->unique()->numerify('#######/A/M/000'),
            'sector' => fake()->randomElement(['IT', 'Banque', 'Industrie', 'Services']),
            'email' => fake()->unique()->companyEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->streetAddress(),
            'governorate' => fake()->randomElement(['Tunis', 'Ariana', 'Sfax', 'Sousse']),
            'city' => fake()->city(),
            'website' => null,
            'status' => 'active',
            'notes' => null,
        ];
    }
}
