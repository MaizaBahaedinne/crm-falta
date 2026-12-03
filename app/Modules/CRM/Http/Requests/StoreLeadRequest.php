<?php

declare(strict_types=1);

namespace App\Modules\CRM\Http\Requests;

use App\Core\Tenancy\Rules\SameTenant;
use App\Core\Tenancy\Rules\TenantMember;
use App\Modules\CRM\Models\Lead;
use App\Modules\CRM\Models\LeadSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->route('lead');

        return $lead instanceof Lead
            ? ($this->user()?->can('update', $lead) ?? false)
            : ($this->user()?->can('create', Lead::class) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'lead_source_id' => ['nullable', 'integer', new SameTenant(LeadSource::class)],
            'event_type' => ['nullable', 'string', 'max:255'],
            'desired_date' => ['nullable', 'date'],
            'city' => ['nullable', 'string', 'max:100'],
            'participants' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'budget_estimate' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'owner_id' => ['nullable', 'integer', new TenantMember],
            'status' => ['sometimes', Rule::in(Lead::STATUSES)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
