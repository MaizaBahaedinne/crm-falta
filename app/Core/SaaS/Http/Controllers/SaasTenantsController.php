<?php

declare(strict_types=1);

namespace App\Core\SaaS\Http\Controllers;

use App\Core\SaaS\Http\Requests\StoreTenantRequest;
use App\Core\SaaS\Http\Requests\UpdateTenantStatusRequest;
use App\Core\SaaS\Models\Plan;
use App\Core\SaaS\Models\SaasInvoice;
use App\Core\SaaS\Models\TenantSubscription;
use App\Core\SaaS\Services\Entitlements;
use App\Core\SaaS\Services\SubscriptionService;
use App\Core\SaaS\Support\SaasPresenter;
use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantService;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

/**
 * Gestion des agences (Super Admin) : création, abonnement, essai,
 * résiliation, suspension. Aucune donnée métier des agences n'est
 * exposée ici (CDC §21) : seulement compteurs et données plateforme.
 */
class SaasTenantsController
{
    public function index(): Response
    {
        return Inertia::render('saas/Tenants', [
            'tenants' => Tenant::query()
                ->withCount('users')
                ->latest()
                ->paginate(25)
                ->through(function (Tenant $tenant): array {
                    $subscription = $tenant->currentSubscription()?->loadMissing('plan');

                    return [
                        'id' => $tenant->id,
                        'name' => $tenant->name,
                        'slug' => $tenant->slug,
                        'status' => $tenant->status,
                        'users_count' => $tenant->users_count,
                        'created_at' => $tenant->created_at?->toDateString(),
                        'plan' => $subscription?->plan?->name,
                        'subscription_status' => $subscription?->status->value,
                        'subscription_label' => $subscription?->status->label(),
                    ];
                }),
            'plans' => $this->planOptions(),
        ]);
    }

    public function show(Tenant $tenant, Entitlements $entitlements): Response
    {
        $tenant->loadCount('users');

        return Inertia::render('saas/TenantShow', [
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'status' => $tenant->status,
                'users_count' => $tenant->users_count,
                'created_at' => $tenant->created_at?->format('d/m/Y'),
                'owners' => $tenant->users()->wherePivot('is_owner', true)->get(['users.id', 'users.name', 'users.email'])
                    ->map(fn (User $u): array => ['name' => $u->name, 'email' => $u->email]),
            ],
            'subscription' => SaasPresenter::subscription($entitlements->subscription($tenant)),
            'quotas' => $entitlements->quotas($tenant),
            'features' => $entitlements->features($tenant),
            'history' => $tenant->subscriptions()->with('plan')->latest('starts_at')->latest('id')->limit(20)->get()
                ->map(fn (TenantSubscription $s): ?array => SaasPresenter::subscription($s)),
            'invoices' => SaasInvoice::query()->where('tenant_id', $tenant->id)->latest('issued_at')->latest('id')->limit(24)->get()
                ->map(fn (SaasInvoice $i): array => SaasPresenter::invoice($i)),
            // Journal plateforme uniquement (log « saas ») : pas d'activité métier.
            'activity' => Activity::query()
                ->where('log_name', 'saas')
                ->where('subject_type', $tenant->getMorphClass())
                ->where('subject_id', $tenant->id)
                ->latest()->limit(30)->get()
                ->map(fn (Activity $a): array => [
                    'id' => $a->id,
                    'description' => $a->description,
                    'causer' => $a->causer?->getAttribute('name') ?? 'Système',
                    'date' => $a->created_at?->format('d/m/Y H:i'),
                ]),
            'plans' => $this->planOptions(),
        ]);
    }

    public function store(StoreTenantRequest $request, TenantService $service, SubscriptionService $subscriptions): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $service, $subscriptions): void {
            $owner = User::query()->firstOrCreate(
                ['email' => $validated['owner_email']],
                [
                    'name' => $validated['owner_name'],
                    // Mot de passe temporaire aléatoire : le propriétaire
                    // passera par la réinitialisation de mot de passe.
                    'password' => Str::password(32),
                ],
            );

            $tenant = $service->createTenant($validated['name'], $owner);

            if (! empty($validated['plan_id'])) {
                $plan = Plan::query()->findOrFail((int) $validated['plan_id']);
                $subscriptions->subscribe($tenant, $plan, (int) ($validated['trial_days'] ?? 0));
            }
        });

        return back()->with('success', 'Agence créée.');
    }

    public function updateStatus(UpdateTenantStatusRequest $request, Tenant $tenant): RedirectResponse
    {
        $status = $request->validated('status');
        $tenant->update(['status' => $status]);

        activity('saas')->performedOn($tenant)->causedBy($request->user())->event('status_changed')
            ->log($status === Tenant::STATUS_ACTIVE ? 'Agence réactivée' : 'Agence suspendue');

        return back()->with('success', 'Statut mis à jour.');
    }

    public function changePlan(Request $request, Tenant $tenant, SubscriptionService $subscriptions): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        $plan = Plan::query()->findOrFail($request->integer('plan_id'));
        $subscriptions->changePlan($tenant, $plan, $request->integer('trial_days'));

        return back()->with('success', "Plan {$plan->name} appliqué à {$tenant->name}.");
    }

    public function extendTrial(Request $request, Tenant $tenant, SubscriptionService $subscriptions): RedirectResponse
    {
        $validated = $request->validate(['days' => ['required', 'integer', 'min:1', 'max:90']]);

        $subscription = $tenant->currentSubscription()
            ?? throw ValidationException::withMessages(['days' => 'Aucun abonnement en cours.']);

        $subscriptions->extendTrial($subscription, (int) $validated['days']);

        return back()->with('success', 'Essai prolongé.');
    }

    public function cancel(Tenant $tenant, SubscriptionService $subscriptions): RedirectResponse
    {
        $subscription = $tenant->currentSubscription()
            ?? throw ValidationException::withMessages(['plan_id' => 'Aucun abonnement en cours.']);

        $subscriptions->cancel($subscription);

        return back()->with('success', 'Abonnement résilié à la fin de la période.');
    }

    /**
     * @return list<array{id: int, name: string, price: string, trial_days: int}>
     */
    private function planOptions(): array
    {
        return array_values(Plan::query()->where('is_active', true)->orderBy('sort_order')->orderBy('price')->get()
            ->map(fn (Plan $p): array => ['id' => $p->id, 'name' => $p->name, 'price' => $p->price, 'trial_days' => $p->trial_days])
            ->all());
    }
}
