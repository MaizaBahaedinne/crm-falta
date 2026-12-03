<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Http\Middleware;

use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantResolver;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * Résout le tenant côté serveur et le place dans le TenantContext.
 * À appliquer sur toutes les routes métier (jamais sur l'espace /saas).
 */
class IdentifyTenant
{
    public function __construct(
        private readonly TenantResolver $resolver,
        private readonly TenantContext $context,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->resolver->resolve($request);

        if ($tenant === null) {
            // Un Super Admin sans agence est renvoyé vers son espace
            // plateforme plutôt que de recevoir un 403 brut.
            if ($request->user()?->isSuperAdmin()) {
                return redirect()->route('saas.dashboard');
            }

            abort(403, 'Aucune agence active associée à ce compte.');
        }

        $this->context->set($tenant);

        // Scope les rôles/permissions spatie sur le tenant courant (mode teams).
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());

        return $next($request);
    }
}
