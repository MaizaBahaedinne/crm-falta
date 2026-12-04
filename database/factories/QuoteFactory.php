<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\CRM\Models\Client;
use App\Modules\Finance\Models\Quote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quote>
 */
class QuoteFactory extends Factory
{
    protected $model = Quote::class;

    public function definition(): array
    {
        return [
            'reference' => 'DV-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'client_id' => Client::factory(),
            'currency' => 'TND',
            'exchange_rate' => '1',
            'tax_rate' => '19.00',
            'discount_amount' => '0',
        ];
    }
}
