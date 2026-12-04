<?php

declare(strict_types=1);

namespace App\Modules\Marketing;

use App\Modules\Marketing\Console\DispatchDueCampaignsCommand;
use Illuminate\Support\ServiceProvider;

class MarketingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([DispatchDueCampaignsCommand::class]);
        }
    }
}
