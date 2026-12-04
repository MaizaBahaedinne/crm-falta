<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Jobs;

use App\Core\Shared\Jobs\TenantAwareJob;
use App\Modules\Marketing\Enums\CampaignStatus;
use App\Modules\Marketing\Mail\CampaignMail;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\CampaignRecipient;
use Illuminate\Support\Facades\Mail;

/**
 * Envoi asynchrone d'une campagne (CDC §11.1). Idempotent : seuls les
 * destinataires "pending" sont traités ; les désinscrits entre-temps
 * sont ignorés (skipped).
 */
class SendCampaignJob extends TenantAwareJob
{
    public int $timeout = 1800;

    public function __construct(public readonly int $campaignId)
    {
        parent::__construct();
    }

    protected function handleForTenant(): void
    {
        $campaign = Campaign::query()->find($this->campaignId);

        if ($campaign === null || $campaign->status !== CampaignStatus::Sending) {
            return;
        }

        $campaign->recipients()
            ->with('subscriber')
            ->where('status', CampaignRecipient::STATUS_PENDING)
            ->chunkById(100, function ($recipients) use ($campaign): void {
                foreach ($recipients as $recipient) {
                    $subscriber = $recipient->subscriber;

                    if ($subscriber === null || ! $subscriber->isSubscribed()) {
                        $recipient->update(['status' => CampaignRecipient::STATUS_SKIPPED]);

                        continue;
                    }

                    try {
                        Mail::to($recipient->email)->send(new CampaignMail($campaign, $subscriber));
                        $recipient->update([
                            'status' => CampaignRecipient::STATUS_SENT,
                            'sent_at' => now(),
                        ]);
                    } catch (\Throwable $e) {
                        $recipient->update([
                            'status' => CampaignRecipient::STATUS_FAILED,
                            'error' => mb_substr($e->getMessage(), 0, 1000),
                        ]);
                    }
                }
            });

        $campaign->forceFill([
            'status' => CampaignStatus::Sent,
            'sent_at' => now(),
            'sent_count' => $campaign->recipients()->where('status', CampaignRecipient::STATUS_SENT)->count(),
            'failed_count' => $campaign->recipients()->where('status', CampaignRecipient::STATUS_FAILED)->count(),
        ])->save();
    }
}
