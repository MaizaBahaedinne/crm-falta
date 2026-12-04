<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\CRM\Models\Client;
use App\Modules\Finance\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        return [
            'reference' => 'FA-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'client_id' => Client::factory(),
            'currency' => 'TND',
            'exchange_rate' => '1',
            'tax_rate' => '19.00',
            'discount_amount' => '0',
        ];
    }
}
