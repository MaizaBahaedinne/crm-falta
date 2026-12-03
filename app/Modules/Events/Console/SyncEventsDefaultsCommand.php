<?php

declare(strict_types=1);

namespace App\Modules\Events\Console;

use App\Core\Tenancy\Models\Tenant;
use App\Modules\Events\Services\EventsDefaultsService;
use Illuminate\Console\Command;

/**
 * Crée le catalogue de concepts par défaut pour les tenants existants —
 * à lancer une fois après le déploiement de la phase 3.
 */
class SyncEventsDefaultsCommand extends Command
{
    protected $signature = 'events:sync-defaults';

    protected $description = 'Crée le catalogue de concepts par défaut pour tous les tenants';

    public function handle(EventsDefaultsService $defaults): int
    {
        Tenant::query()->each(function (Tenant $tenant) use ($defaults): void {
            $defaults->seed($tenant);
            $this->info("Catalogue par défaut : {$tenant->name}");
        });

        return self::SUCCESS;
    }
}
