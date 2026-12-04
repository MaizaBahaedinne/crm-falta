<?php

declare(strict_types=1);

namespace App\Modules\Marketing;

use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Services\Entitlements;
use App\Core\Tenancy\Models\Tenant;
use App\Modules\Marketing\Console\DispatchDueCampaignsCommand;
use App\Modules\Marketing\Models\CampaignRecipient;
use Illuminate\Support\ServiceProvider;

class MarketingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        // Quota « emails marketing par mois » (phase 8).
        $this->app->make(Entitlements::class)->registerUsage(
            Quota::EmailsPerMonth,
            fn (Tenant $tenant): int => CampaignRecipient::query()->withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('created_at', '>=', now()->startOfMonth())
                ->count(),
        );

        if ($this->app->runningInConsole()) {
            $this->commands([DispatchDueCampaignsCommand::class]);
        }
    }
}
