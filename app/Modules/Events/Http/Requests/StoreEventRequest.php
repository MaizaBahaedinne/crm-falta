<?php

declare(strict_types=1);

namespace App\Modules\Events\Http\Requests;

use App\Core\Tenancy\Rules\SameTenant;
use App\Core\Tenancy\Rules\TenantMember;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventConcept;
use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event
            ? ($this->user()?->can('update', $event) ?? false)
            : ($this->user()?->can('create', Event::class) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer', new SameTenant(Client::class)],
            'opportunity_id' => ['nullable', 'integer', new SameTenant(Opportunity::class)],
            'concept_id' => ['nullable', 'integer', new SameTenant(EventConcept::class)],
            'event_type' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'city' => ['nullable', 'string', 'max:100'],
            'governorate' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'venue' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'expected_participants' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'actual_participants' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'estimated_budget' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'actual_budget' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'manager_id' => ['nullable', 'integer', new TenantMember],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
