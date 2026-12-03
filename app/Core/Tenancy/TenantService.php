<?php

declare(strict_types=1);

namespace App\Core\Tenancy;

use App\Core\Security\DefaultRoles;
use App\Core\Tenancy\Events\TenantCreated;
use App\Core\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Provisionnement d'une agence : tenant + appartenance du propriétaire
 * + rôles/permissions par défaut du tenant (mode teams).
 */
class TenantService
{
    public function createTenant(string $name, User $owner): Tenant
    {
        $tenant = DB::transaction(function () use ($name, $owner): Tenant {
            $tenant = Tenant::query()->create([
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
                'status' => Tenant::STATUS_ACTIVE,
            ]);

            $tenant->users()->attach($owner->getKey(), ['is_owner' => true]);

            $this->seedRoles($tenant);

            $registrar = app(PermissionRegistrar::class);
            $previousTeamId = $registrar->getPermissionsTeamId();
            $registrar->setPermissionsTeamId($tenant->getKey());

            try {
                $owner->assignRole(DefaultRoles::TENANT_OWNER);
            } finally {
                $registrar->setPermissionsTeamId($previousTeamId);
            }

            return $tenant;
        });

        // Hors transaction : les modules métier créent leurs données par
        // défaut (pipeline, sources de leads…) via leurs listeners.
        TenantCreated::dispatch($tenant);

        return $tenant;
    }

    /**
     * Crée les permissions globales manquantes et les rôles du tenant.
     */
    public function seedRoles(Tenant $tenant): void
    {
        foreach (DefaultRoles::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($tenant->getKey());

        try {
            foreach (DefaultRoles::map() as $role => $permissions) {
                Role::findOrCreate($role, 'web')->syncPermissions($permissions);
            }
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (Tenant::query()->withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }
}
