<?php

declare(strict_types=1);

namespace App\Modules\CRM\Listeners;

use App\Core\Tenancy\Events\TenantCreated;
use App\Modules\CRM\Services\CrmDefaultsService;

class SeedCrmDefaults
{
    public function __construct(private readonly CrmDefaultsService $defaults) {}

    public function handle(TenantCreated $event): void
    {
        $this->defaults->seed($event->tenant);
    }
}
