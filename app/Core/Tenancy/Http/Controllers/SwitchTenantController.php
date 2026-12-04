<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Http\Controllers;

use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SwitchTenantController
{
    public function __invoke(Request $request, TenantResolver $resolver): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
        ]);

        $tenant = Tenant::query()->findOrFail((int) $validated['tenant_id']);

        // Une agence suspendue n'est pas sélectionnable (elle n'apparaît pas dans le menu).
        abort_unless($tenant->isActive(), 403, 'Cette agence est suspendue.');

        // Vérifie l'appartenance côté serveur (403 sinon).
        $resolver->switchTo($request, $tenant);

        // Retour au tableau de bord : la page en cours appartenait à l'autre agence.
        return redirect()->route('dashboard')->with('success', "Agence active : {$tenant->name}.");
    }
}
