<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Services;

use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Services\Entitlements;
use App\Modules\Marketing\Enums\CampaignStatus;
use App\Modules\Marketing\Jobs\SendCampaignJob;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\CampaignRecipient;
use App\Modules\Marketing\Models\EmailSubscriber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CampaignService
{
    /**
     * Prépare la liste des destinataires (abonnés actifs uniquement) et
     * lance l'envoi en arrière-plan (CDC §11.1 — envoi asynchrone).
     */
    public function send(Campaign $campaign): void
    {
        if (! $campaign->status->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Cette campagne a déjà été envoyée ou annulée.',
            ]);
        }

        DB::transaction(function () use ($campaign): void {
            $subscribers = EmailSubscriber::query()
                ->whereNull('unsubscribed_at')
                ->get(['id', 'email']);

            if ($subscribers->isEmpty()) {
                throw ValidationException::withMessages([
                    'status' => 'Aucun abonné actif : synchronisez d\'abord votre audience.',
                ]);
            }

            // Quota du plan (phase 8) : toute la campagne doit tenir.
            app(Entitlements::class)->ensureAvailable(Quota::EmailsPerMonth, $subscribers->count());

            foreach ($subscribers as $subscriber) {
                CampaignRecipient::query()->firstOrCreate(
                    ['campaign_id' => $campaign->id, 'subscriber_id' => $subscriber->id],
                    ['email' => $subscriber->email, 'status' => CampaignRecipient::STATUS_PENDING],
                );
            }

            $campaign->forceFill([
                'status' => CampaignStatus::Sending,
                'total_count' => $campaign->recipients()->count(),
            ])->save();
        });

        SendCampaignJob::dispatch($campaign->id);
    }
}
