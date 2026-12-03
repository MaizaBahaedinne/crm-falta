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

        // Vérifie l'appartenance côté serveur (403 sinon).
        $resolver->switchTo($request, $tenant);

        return redirect()->route('dashboard');
    }
}
