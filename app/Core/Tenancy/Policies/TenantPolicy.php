<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Policies;

use App\Core\Tenancy\Models\Tenant;
use App\Models\User;

class TenantPolicy
{
    /**
     * Gérer les paramètres de l'agence : propriétaire uniquement
     * (ou permission settings.manage dans le tenant courant).
     */
    public function manage(User $user, Tenant $tenant): bool
    {
        if ($user->ownsTenant($tenant)) {
            return true;
        }

        return $user->belongsToTenant($tenant) && $user->can('settings.manage');
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $user->belongsToTenant($tenant);
    }
}
