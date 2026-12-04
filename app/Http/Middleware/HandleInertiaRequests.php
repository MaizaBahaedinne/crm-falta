<?php

namespace App\Http\Middleware;

use App\Core\Tenancy\TenantResolver;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'isSuperAdmin' => $request->user()?->isSuperAdmin() ?? false,
                'hasTenant' => $request->user()
                    ? $request->user()->tenants()->where('status', 'active')->exists()
                    : false,
                // Closure : évaluée après le middleware tenant (team id spatie posé).
                'canManageTeam' => fn () => $request->user()?->can('users.manage') ?? false,
                // Sélecteur d'agence (CDC §16) pour les membres multi-agences.
                'tenants' => $request->user()
                    ?->tenants()->where('status', 'active')->get(['tenants.id', 'tenants.name'])
                    ->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])
                    ->values() ?? [],
                'currentTenantId' => $request->hasSession()
                    ? $request->session()->get(TenantResolver::SESSION_KEY)
                    : null,
            ],
            // Clé publique VAPID (non secrète) pour l'abonnement Web Push.
            'pwa' => [
                'vapidPublicKey' => config('webpush.vapid.public_key'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
