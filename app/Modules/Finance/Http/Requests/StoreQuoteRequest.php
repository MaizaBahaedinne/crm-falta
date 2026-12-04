<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Requests;

use App\Core\Tenancy\Rules\SameTenant;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\Events\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('quotes.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', new SameTenant(Client::class)],
            'event_id' => ['nullable', 'integer', new SameTenant(Event::class)],
            'opportunity_id' => ['nullable', 'integer', new SameTenant(Opportunity::class)],
            'currency' => ['required', Rule::in(['TND', 'EUR', 'USD'])],
            'exchange_rate' => ['required_unless:currency,TND', 'nullable', 'numeric', 'gt:0'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'valid_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.label' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:1000'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function documentAttributes(): array
    {
        $data = $this->safe()->except('items');
        $data['exchange_rate'] = $data['currency'] === 'TND' ? '1' : (string) $data['exchange_rate'];
        $data['discount_amount'] = (string) ($data['discount_amount'] ?? 0);

        return $data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function itemsPayload(): array
    {
        return array_values($this->validated('items'));
    }
}
