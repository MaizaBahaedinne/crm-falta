<?php

namespace App\Http\Middleware;

use App\Core\Notifications\Http\Controllers\NotificationsController;
use App\Core\SaaS\Enums\SubscriptionStatus;
use App\Core\SaaS\Models\SaasInvoice;
use App\Core\SaaS\Services\Entitlements;
use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantResolver;
use Illuminate\Http\Request;
use Inertia\Inertia;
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
        $this->relaySessionFlash($request);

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
                // Modules inclus dans le plan de l'agence (phase 8).
                'features' => fn () => app(TenantContext::class)->has()
                    ? app(Entitlements::class)->features()
                    : [],
                // Compteur de la cloche (rafraîchi à chaque navigation, puis par interrogation).
                'unreadNotifications' => fn () => $request->user()
                    ? NotificationsController::inbox($request)->whereNull('read_at')->count()
                    : 0,
                'canManageBilling' => fn () => app(TenantContext::class)->has()
                    && ($request->user()?->can('settings.manage') ?? false),
            ],
            // Bandeau d'abonnement (essai, retard de paiement) pour les gestionnaires.
            'subscriptionNotice' => fn () => $this->subscriptionNotice($request),
            // Clé publique VAPID (non secrète) pour l'abonnement Web Push.
            'pwa' => [
                'vapidPublicKey' => config('webpush.vapid.public_key'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Les contrôleurs signalent leurs succès par ->with('success', …) : on
     * les relaie en toast Inertia (seul canal affiché par l'interface).
     */
    private function relaySessionFlash(Request $request): void
    {
        if (! $request->hasSession() || ($request->expectsJson() && ! $request->header('X-Inertia'))) {
            return;
        }

        foreach (['success', 'error', 'warning', 'info'] as $type) {
            $message = $request->session()->get($type);

            if (is_string($message) && $message !== '') {
                Inertia::flash('toast', ['type' => $type, 'message' => $message]);

                return;
            }
        }
    }

    /**
     * @return array{type: string, message: string}|null
     */
    private function subscriptionNotice(Request $request): ?array
    {
        if (! app(TenantContext::class)->has() || ! ($request->user()?->can('settings.manage') ?? false)) {
            return null;
        }

        $subscription = app(Entitlements::class)->subscription();

        if ($subscription === null) {
            return null;
        }

        $planName = $subscription->plan->name ?? '';

        if ($subscription->status === SubscriptionStatus::PastDue) {
            $overdue = SaasInvoice::query()
                ->where('subscription_id', $subscription->id)
                ->where('status', SaasInvoice::STATUS_ISSUED)
                ->whereDate('due_at', '<', today())
                ->count();

            return ['type' => 'error', 'message' => "{$overdue} facture(s) d'abonnement en retard de paiement. Régularisez pour éviter une suspension."];
        }

        if ($subscription->status === SubscriptionStatus::Trialing && $subscription->trial_ends_at !== null) {
            $days = (int) ceil(now()->diffInHours($subscription->trial_ends_at, false) / 24);

            if ($days <= 7) {
                return ['type' => 'warning', 'message' => $days <= 0
                    ? "Votre essai du plan {$planName} se termine aujourd'hui."
                    : "Votre essai du plan {$planName} se termine dans {$days} jour(s)."];
            }
        }

        if ($subscription->status === SubscriptionStatus::Cancelled && $subscription->current_period_end !== null) {
            return ['type' => 'warning', 'message' => "Abonnement {$planName} résilié : il prend fin le {$subscription->current_period_end->format('d/m/Y')}."];
        }

        return null;
    }
}
