<?php

declare(strict_types=1);

namespace App\Core\SaaS\Http\Controllers;

use App\Core\Security\UserAdministration;
use App\Core\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

/**
 * Gestion globale des utilisateurs de la plateforme (Super Admin, CDC §21).
 * Aucune donnée métier des agences : comptes, appartenances, rôles, sécurité.
 */
class SaasUsersController
{
    public function __construct(private readonly UserAdministration $admin) {}

    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();

        $users = User::query()
            ->with(['tenants' => fn ($q) => $q->orderBy('name')->select('tenants.id', 'tenants.name', 'tenants.status')])
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($status === 'active', fn (Builder $q) => $q->whereNull('suspended_at'))
            ->when($status === 'suspended', fn (Builder $q) => $q->whereNotNull('suspended_at'))
            ->when($status === 'super_admin', fn (Builder $q) => $q->where('is_super_admin', true))
            ->when($status === 'unverified', fn (Builder $q) => $q->whereNull('email_verified_at'))
            ->when($status === 'no_tenant', fn (Builder $q) => $q->whereDoesntHave('tenants'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $roles = UserAdministration::rolesByTenant(array_values($users->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->all()));

        return Inertia::render('saas/Users', [
            'users' => $users->through(fn (User $user): array => [
                ...$this->summary($user),
                'tenants' => $this->memberships($user, $roles[$user->id] ?? []),
            ]),
            'filters' => ['search' => $search, 'status' => $status],
            'stats' => [
                'total' => User::query()->count(),
                'suspended' => User::query()->whereNotNull('suspended_at')->count(),
                'superAdmins' => User::query()->where('is_super_admin', true)->count(),
                'activeLast30' => User::query()->where('last_login_at', '>=', now()->subDays(30))->count(),
            ],
            'tenants' => $this->tenantOptions(),
            'roles' => UserAdministration::assignableRoles(),
        ]);
    }

    public function show(Request $request, User $user): Response
    {
        $user->load(['tenants' => fn ($q) => $q->orderBy('name')->select('tenants.id', 'tenants.name', 'tenants.status')]);
        $roles = UserAdministration::rolesByTenant([$user->id]);

        return Inertia::render('saas/UserShow', [
            'user' => [
                ...$this->summary($user),
                'suspension_reason' => $user->suspension_reason,
                'last_login_ip' => $user->last_login_ip,
                'created_at' => $user->created_at?->format('d/m/Y'),
                'is_self' => $request->user()?->is($user) ?? false,
            ],
            'memberships' => $this->memberships($user, $roles[$user->id] ?? []),
            // Actions menées SUR ce compte et PAR ce compte dans le journal plateforme.
            'activity' => Activity::query()
                ->where('log_name', 'saas')
                ->where(fn ($q) => $q
                    ->where(fn ($q) => $q->where('subject_type', $user->getMorphClass())->where('subject_id', $user->id))
                    ->orWhere(fn ($q) => $q->where('causer_type', $user->getMorphClass())->where('causer_id', $user->id)))
                ->with('causer')
                ->latest()->latest('id')->limit(30)->get()
                ->map(fn (Activity $a): array => [
                    'id' => $a->id,
                    'description' => $a->description,
                    'causer' => $a->causer?->getAttribute('name') ?? 'Système',
                    'by_user' => $a->causer_type === $user->getMorphClass() && (int) $a->causer_id === $user->id,
                    'date' => $a->created_at?->format('d/m/Y H:i'),
                ]),
            'tenants' => $this->tenantOptions(),
            'roles' => UserAdministration::assignableRoles(),
            'mailConfigured' => ! in_array(config('mail.default'), ['log', 'array'], true),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['nullable', 'string', PasswordRule::default()],
            'tenant_id' => ['nullable', 'integer', Rule::exists('tenants', 'id')],
            'role' => ['nullable', 'required_with:tenant_id', Rule::in(UserAdministration::assignableRoles())],
        ]);

        $tenant = isset($validated['tenant_id']) ? Tenant::query()->findOrFail((int) $validated['tenant_id']) : null;

        $user = $this->admin->create(
            $this->actor($request),
            $validated['name'],
            $validated['email'],
            $validated['password'] ?? null,
            $tenant,
            $validated['role'] ?? null,
        );

        return redirect()->route('saas.users.show', $user)->with('success', empty($validated['password'])
            ? 'Compte créé. Un lien pour définir le mot de passe a été envoyé.'
            : 'Compte créé.');
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $this->admin->suspend($this->actor($request), $user, $validated['reason'] ?? null);

        return back()->with('success', "Compte de {$user->name} suspendu.");
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        $this->admin->reactivate($this->actor($request), $user);

        return back()->with('success', "Compte de {$user->name} réactivé.");
    }

    public function sendPasswordReset(Request $request, User $user): RedirectResponse
    {
        $status = $this->admin->sendPasswordReset($this->actor($request), $user);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', "Lien de réinitialisation envoyé à {$user->email}.")
            : back()->with('error', __($status));
    }

    public function verifyEmail(Request $request, User $user): RedirectResponse
    {
        $this->admin->markEmailVerified($this->actor($request), $user);

        return back()->with('success', 'Adresse email vérifiée.');
    }

    public function resetTwoFactor(Request $request, User $user): RedirectResponse
    {
        $this->admin->resetTwoFactor($this->actor($request), $user);

        return back()->with('success', 'Double authentification désactivée.');
    }

    public function revokeSessions(Request $request, User $user): RedirectResponse
    {
        $this->admin->revokeSessions($this->actor($request), $user);

        return back()->with('success', 'Toutes les sessions de ce compte ont été fermées.');
    }

    public function superAdmin(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate(['value' => ['required', 'boolean']]);
        $this->admin->setSuperAdmin($this->actor($request), $user, (bool) $validated['value']);

        return back()->with('success', $validated['value'] ? 'Droits Super Admin accordés.' : 'Droits Super Admin retirés.');
    }

    public function addMembership(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'integer', Rule::exists('tenants', 'id')],
            'role' => ['required', Rule::in(UserAdministration::assignableRoles())],
        ]);

        $tenant = Tenant::query()->findOrFail((int) $validated['tenant_id']);
        $this->admin->addToTenant($this->actor($request), $user, $tenant, $validated['role']);

        return back()->with('success', "Ajouté à l'agence {$tenant->name}.");
    }

    public function updateMembership(Request $request, User $user, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate(['role' => ['required', Rule::in(UserAdministration::assignableRoles())]]);
        $this->admin->changeTenantRole($this->actor($request), $user, $tenant, $validated['role']);

        return back()->with('success', 'Rôle mis à jour.');
    }

    public function removeMembership(Request $request, User $user, Tenant $tenant): RedirectResponse
    {
        $this->admin->removeFromTenant($this->actor($request), $user, $tenant);

        return back()->with('success', "Retiré de l'agence {$tenant->name}.");
    }

    /** @return array<string, mixed> */
    private function summary(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_super_admin' => $user->isSuperAdmin(),
            'is_suspended' => $user->isSuspended(),
            'email_verified' => $user->email_verified_at !== null,
            'two_factor' => $user->two_factor_confirmed_at !== null,
            'last_login_at' => $user->last_login_at?->format('d/m/Y H:i'),
        ];
    }

    /**
     * @param  array<int, list<string>>  $rolesByTenant
     * @return list<array<string, mixed>>
     */
    private function memberships(User $user, array $rolesByTenant): array
    {
        return array_values($user->tenants->map(fn (Tenant $tenant): array => [
            'id' => $tenant->id,
            'name' => $tenant->name,
            'status' => $tenant->status,
            'is_owner' => (bool) $tenant->getRelationValue('pivot')->is_owner,
            'roles' => $rolesByTenant[$tenant->id] ?? [],
        ])->all());
    }

    /** @return list<array{id: int, name: string}> */
    private function tenantOptions(): array
    {
        return array_values(Tenant::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (Tenant $t): array => ['id' => $t->id, 'name' => $t->name])
            ->all());
    }

    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }
}
