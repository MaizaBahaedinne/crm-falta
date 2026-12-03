<?php

declare(strict_types=1);

namespace App\Core\Shared\Jobs;

use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Classe de base de tout job métier : capture le tenant courant au dispatch
 * et restaure le TenantContext à l'exécution (CDC §5.3 — les jobs
 * transportent explicitement leur contexte tenant).
 */
abstract class TenantAwareJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tenantId;

    public function __construct()
    {
        $context = app(TenantContext::class);

        if (! $context->has()) {
            throw new RuntimeException(sprintf(
                'Impossible de dispatcher %s sans tenant courant.',
                static::class,
            ));
        }

        $this->tenantId = $context->id();
    }

    final public function handle(): void
    {
        $tenant = Tenant::query()->findOrFail($this->tenantId);

        app(TenantContext::class)->runFor($tenant, function () use ($tenant): void {
            app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());

            $this->handleForTenant();
        });
    }

    abstract protected function handleForTenant(): void;
}
