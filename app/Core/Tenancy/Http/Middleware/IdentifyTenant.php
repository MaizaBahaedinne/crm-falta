<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Http\Middleware;

use App\Core\SaaS\Services\Entitlements;
use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantResolver;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * Résout le tenant côté serveur et le place dans le TenantContext.
 * À appliquer sur toutes les routes métier (jamais sur l'espace /saas).
 *
 * Mode « tenant:optional » (paramètres, notifications) : l'agence est
 * résolue si le compte en a une, sinon la requête continue sans contexte.
 */
class IdentifyTenant
{
    public function __construct(
        private readonly TenantResolver $resolver,
        private readonly TenantContext $context,
        private readonly Entitlements $entitlements,
    ) {}

    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $tenant = $this->resolver->resolve($request);

        if ($tenant === null && $mode === 'optional') {
            return $next($request);
        }

        if ($tenant === null) {
            $user = $request->user();

            // Un Super Admin sans agence est renvoyé vers son espace
            // plateforme plutôt que de recevoir un 403 brut.
            if ($user?->isSuperAdmin()) {
                return redirect()->route('saas.dashboard');
            }

            // Membre d'agences toutes suspendues : pas de création d'agence.
            if ($user === null || $user->tenants()->exists() || $request->expectsJson()) {
                abort(403, 'Aucune agence active associée à ce compte. Contactez le support.');
            }

            // Compte sans agence (phase 8) : création guidée de l'agence.
            return redirect()->route('onboarding.create');
        }

        $this->context->set($tenant);
        $this->entitlements->flush();

        // Scope les rôles/permissions spatie sur le tenant courant (mode teams).
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());

        return $next($request);
    }
}
