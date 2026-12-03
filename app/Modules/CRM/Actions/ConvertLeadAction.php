<?php

declare(strict_types=1);

namespace App\Modules\CRM\Actions;

use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Lead;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\CRM\Models\Pipeline;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Convertit un prospect en client + opportunité sans perdre son historique
 * (CDC §7.2) : le lead est conservé, marqué "converted" et lié aux deux
 * entités créées.
 */
class ConvertLeadAction
{
    public function execute(Lead $lead): Client
    {
        if ($lead->isConverted()) {
            throw new RuntimeException('Ce prospect est déjà converti.');
        }

        return DB::transaction(function () use ($lead): Client {
            $client = Client::query()->create([
                'type' => $lead->company ? Client::TYPE_COMPANY : Client::TYPE_INDIVIDUAL,
                'name' => $lead->company ?? $lead->name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'city' => $lead->city,
                'lead_source_id' => $lead->lead_source_id,
                'owner_id' => $lead->owner_id,
                'status' => 'active',
            ]);

            if ($lead->company !== null && $lead->name !== '') {
                $client->contacts()->create([
                    'name' => $lead->name,
                    'email' => $lead->email,
                    'phone' => $lead->phone,
                    'is_primary' => true,
                ]);
            }

            $pipeline = Pipeline::default();

            if ($pipeline === null) {
                throw new RuntimeException('Aucun pipeline par défaut pour cette agence.');
            }

            $firstStage = $pipeline->stages()->firstOrFail();

            $opportunity = Opportunity::query()->create([
                'pipeline_id' => $pipeline->id,
                'stage_id' => $firstStage->id,
                'client_id' => $client->id,
                'lead_id' => $lead->id,
                'title' => $lead->event_type !== null
                    ? "{$lead->event_type} — {$client->name}"
                    : "Opportunité — {$client->name}",
                'amount' => $lead->budget_estimate,
                'currency' => 'TND',
                'expected_close_date' => $lead->desired_date,
                'owner_id' => $lead->owner_id,
            ]);

            $lead->forceFill([
                'status' => Lead::STATUS_CONVERTED,
                'client_id' => $client->id,
                'opportunity_id' => $opportunity->id,
            ])->save();

            activity()
                ->performedOn($lead)
                ->causedBy(auth()->user())
                ->withProperties(['client_id' => $client->id, 'opportunity_id' => $opportunity->id])
                ->event('converted')
                ->log('Prospect converti en client et opportunité');

            return $client;
        });
    }
}
