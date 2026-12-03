<?php

declare(strict_types=1);

namespace App\Modules\CRM\Http\Requests;

use App\Core\Tenancy\Rules\SameTenant;
use App\Core\Tenancy\Rules\TenantMember;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\LeadSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $client = $this->route('client');

        return $client instanceof Client
            ? ($this->user()?->can('update', $client) ?? false)
            : ($this->user()?->can('create', Client::class) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in([Client::TYPE_COMPANY, Client::TYPE_INDIVIDUAL])],
            'name' => ['required', 'string', 'max:255'],
            'trade_name' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'sector' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'governorate' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:255'],
            'lead_source_id' => ['nullable', 'integer', new SameTenant(LeadSource::class)],
            'owner_id' => ['nullable', 'integer', new TenantMember],
            'status' => ['required', Rule::in(Client::STATUSES)],
            'notes' => ['nullable', 'string', 'max:5000'],
            'force' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Détection des doublons (CDC §7.1) : email ou matricule fiscal déjà
     * présents → refus, sauf si force=true.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($this->boolean('force')) {
                return;
            }

            $email = $this->input('email');
            $taxId = $this->input('tax_id');
            $routeClient = $this->route('client');
            $ignoreId = $routeClient instanceof Client ? $routeClient->id : null;

            $query = Client::query()
                ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                ->where(function ($q) use ($email, $taxId): void {
                    $q->when($email, fn ($qq) => $qq->orWhere('email', $email))
                        ->when($taxId, fn ($qq) => $qq->orWhere('tax_id', $taxId));
                });

            if (($email || $taxId) && $query->exists()) {
                $v->errors()->add('duplicate', 'Un client avec cet email ou ce matricule fiscal existe déjà. Cochez "forcer" pour créer quand même.');
            }
        });
    }
}
