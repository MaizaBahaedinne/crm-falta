<?php

declare(strict_types=1);

namespace App\Modules\Events;

use App\Core\Tenancy\Events\TenantCreated;
use App\Modules\Events\Console\SyncEventsDefaultsCommand;
use App\Modules\Events\Listeners\SeedEventsDefaults;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Policies\EventPolicy;
use Illuminate\Support\Facades\Event as EventBus;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class EventsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Event::class, EventPolicy::class);

        EventBus::listen(TenantCreated::class, SeedEventsDefaults::class);

        $this->loadRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([SyncEventsDefaultsCommand::class]);
        }
    }
}
