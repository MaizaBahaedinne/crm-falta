<?php

declare(strict_types=1);

namespace App\Modules\CRM;

use App\Core\Tenancy\Events\TenantCreated;
use App\Modules\CRM\Console\SyncCrmDefaultsCommand;
use App\Modules\CRM\Listeners\SeedCrmDefaults;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Lead;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\CRM\Policies\ClientPolicy;
use App\Modules\CRM\Policies\LeadPolicy;
use App\Modules\CRM\Policies\OpportunityPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class CrmServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Lead::class, LeadPolicy::class);
        Gate::policy(Opportunity::class, OpportunityPolicy::class);

        Event::listen(TenantCreated::class, SeedCrmDefaults::class);

        $this->loadRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([SyncCrmDefaultsCommand::class]);
        }
    }
}
