<?php

declare(strict_types=1);

namespace App\Modules\CRM\Http\Requests;

use App\Core\Tenancy\Rules\SameTenant;
use App\Core\Tenancy\Rules\TenantMember;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\CRM\Models\PipelineStage;
use Illuminate\Foundation\Http\FormRequest;

class StoreOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $opportunity = $this->route('opportunity');

        return $opportunity instanceof Opportunity
            ? ($this->user()?->can('update', $opportunity) ?? false)
            : ($this->user()?->can('create', Opportunity::class) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer', new SameTenant(Client::class)],
            'stage_id' => ['required_without:id', 'integer', new SameTenant(PipelineStage::class)],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'expected_close_date' => ['nullable', 'date'],
            'owner_id' => ['nullable', 'integer', new TenantMember],
        ];
    }
}
