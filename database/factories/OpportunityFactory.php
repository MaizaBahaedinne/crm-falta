<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\CRM\Models\Opportunity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Opportunity>
 */
class OpportunityFactory extends Factory
{
    protected $model = Opportunity::class;

    public function definition(): array
    {
        return [
            // pipeline_id et stage_id sont fournis par l'appelant (ils
            // dépendent du pipeline par défaut du tenant courant).
            'title' => 'Événement '.fake()->company(),
            'amount' => (string) fake()->numberBetween(5000, 120000).'.000',
            'currency' => 'TND',
            'expected_close_date' => fake()->dateTimeBetween('+1 week', '+3 months'),
            'position' => 0,
        ];
    }
}
