<?php

declare(strict_types=1);

namespace App\Modules\Finance;

use App\Core\Shared\Contracts\EventProfitabilityProvider;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Quote;
use App\Modules\Finance\Policies\InvoicePolicy;
use App\Modules\Finance\Policies\QuotePolicy;
use App\Modules\Finance\Services\ProfitabilityService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class FinanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            EventProfitabilityProvider::class,
            ProfitabilityService::class,
        );
    }

    public function boot(): void
    {
        Gate::policy(Quote::class, QuotePolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);

        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
