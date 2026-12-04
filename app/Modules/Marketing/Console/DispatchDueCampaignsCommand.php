<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Console;

use App\Core\Tenancy\TenantContext;
use App\Modules\Marketing\Enums\CampaignStatus;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Services\CampaignService;
use Illuminate\Console\Command;

/**
 * Déclenche les campagnes programmées arrivées à échéance. Exécutée
 * chaque minute par le scheduler (cron `php artisan schedule:run`).
 */
class DispatchDueCampaignsCommand extends Command
{
    protected $signature = 'campaigns:dispatch-due';

    protected $description = 'Envoie les campagnes programmées arrivées à échéance';

    public function handle(CampaignService $service, TenantContext $context): int
    {
        // Console sans contexte tenant : la requête est volontairement
        // globale, puis chaque campagne est traitée dans son tenant.
        $due = Campaign::query()
            ->with('tenant')
            ->where('status', CampaignStatus::Scheduled)
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($due as $campaign) {
            $context->runFor($campaign->tenant, function () use ($campaign, $service): void {
                $service->send($campaign);
            });
            $this->info("Campagne lancée : {$campaign->name}");
        }

        return self::SUCCESS;
    }
}
