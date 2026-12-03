<?php

declare(strict_types=1);

namespace App\Core\Security\Console;

use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantService;
use Illuminate\Console\Command;

/**
 * Resynchronise rôles et permissions de chaque tenant après une mise à
 * jour de DefaultRoles (à lancer après chaque déploiement qui ajoute
 * des permissions, précédé de SystemSeeder).
 */
class SyncTenantRolesCommand extends Command
{
    protected $signature = 'tenants:sync-roles';

    protected $description = 'Resynchronise les rôles/permissions par défaut de tous les tenants';

    public function handle(TenantService $service): int
    {
        Tenant::query()->each(function (Tenant $tenant) use ($service): void {
            $service->seedRoles($tenant);
            $this->info("Rôles synchronisés : {$tenant->name}");
        });

        return self::SUCCESS;
    }
}
