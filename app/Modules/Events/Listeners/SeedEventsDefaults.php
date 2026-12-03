<?php

declare(strict_types=1);

namespace App\Modules\Events\Listeners;

use App\Core\Tenancy\Events\TenantCreated;
use App\Modules\Events\Services\EventsDefaultsService;

class SeedEventsDefaults
{
    public function __construct(private readonly EventsDefaultsService $defaults) {}

    public function handle(TenantCreated $event): void
    {
        $this->defaults->seed($event->tenant);
    }
}
