<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Services;

use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Lead;
use App\Modules\Marketing\Models\EmailSubscriber;

/**
 * Synchronise l'audience depuis les clients et prospects du tenant
 * (emails dédupliqués). Ne réinscrit JAMAIS un désinscrit (consentement,
 * CDC §11.1).
 */
class SubscriberSyncService
{
    /**
     * @return array{created: int, skipped: int}
     */
    public function syncFromCrm(): array
    {
        $created = 0;
        $skipped = 0;

        $candidates = [];

        foreach (Client::query()->whereNotNull('email')->get(['id', 'name', 'email']) as $client) {
            $candidates[mb_strtolower((string) $client->email)] ??= [
                'name' => $client->name, 'client_id' => $client->id, 'lead_id' => null,
            ];
        }

        foreach (Lead::query()->whereNotNull('email')->get(['id', 'name', 'email']) as $lead) {
            $candidates[mb_strtolower((string) $lead->email)] ??= [
                'name' => $lead->name, 'client_id' => null, 'lead_id' => $lead->id,
            ];
        }

        foreach ($candidates as $email => $data) {
            $exists = EmailSubscriber::query()->where('email', $email)->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            EmailSubscriber::query()->create(['email' => $email, ...$data]);
            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }
}
