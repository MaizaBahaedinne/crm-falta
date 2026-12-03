<?php

declare(strict_types=1);

namespace App\Modules\CRM\Console;

use App\Core\Tenancy\Models\Tenant;
use App\Modules\CRM\Services\CrmDefaultsService;
use Illuminate\Console\Command;

/**
 * Crée les données CRM par défaut (pipeline, sources) pour les tenants
 * existants — à lancer une fois après le déploiement de la phase 2.
 */
class SyncCrmDefaultsCommand extends Command
{
    protected $signature = 'crm:sync-defaults';

    protected $description = 'Crée le pipeline et les sources par défaut pour tous les tenants';

    public function handle(CrmDefaultsService $defaults): int
    {
        Tenant::query()->each(function (Tenant $tenant) use ($defaults): void {
            $defaults->seed($tenant);
            $this->info("Défauts CRM : {$tenant->name}");
        });

        return self::SUCCESS;
    }
}
