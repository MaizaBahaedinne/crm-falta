<?php

declare(strict_types=1);

namespace App\Core\Tenancy;

use App\Core\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Détermine le tenant courant exclusivement à partir de l'appartenance
 * authentifiée (tenant_user). Le choix mémorisé en session n'est honoré
 * que s'il correspond à une appartenance réelle de l'utilisateur.
 */
class TenantResolver
{
    public const SESSION_KEY = 'current_tenant_id';

    public function resolve(Request $request): ?Tenant
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        $memberships = $user->tenants()->where('status', Tenant::STATUS_ACTIVE)->get();

        if ($memberships->isEmpty()) {
            return null;
        }

        $sessionTenantId = $request->session()->get(self::SESSION_KEY);

        if ($sessionTenantId !== null) {
            $fromSession = $memberships->firstWhere('id', (int) $sessionTenantId);

            if ($fromSession !== null) {
                return $fromSession;
            }
        }

        $tenant = $memberships->first();
        $request->session()->put(self::SESSION_KEY, $tenant->getKey());

        return $tenant;
    }

    public function switchTo(Request $request, Tenant $tenant): void
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User && $user->belongsToTenant($tenant),
            403,
            'Vous n\'appartenez pas à cette agence.',
        );

        $request->session()->put(self::SESSION_KEY, $tenant->getKey());
    }
}
