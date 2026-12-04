<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Requests;

use App\Core\Tenancy\Rules\SameTenant;
use App\Modules\Events\Models\Event;
use App\Modules\Vendors\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Gestion des dépenses : profils financiers (invoices.create).
        return $this->user()?->can('invoices.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', Rule::in(['TND', 'EUR', 'USD'])],
            'exchange_rate' => ['required_unless:currency,TND', 'nullable', 'numeric', 'gt:0'],
            'status' => ['required', Rule::in(['committed', 'paid'])],
            'event_id' => ['nullable', 'integer', new SameTenant(Event::class)],
            'vendor_id' => ['nullable', 'integer', new SameTenant(Vendor::class)],
            'spent_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = $this->validated();
        $data['exchange_rate'] = $data['currency'] === 'TND' ? '1' : (string) $data['exchange_rate'];

        return $data;
    }
}
