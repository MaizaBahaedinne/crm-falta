<?php

declare(strict_types=1);

namespace App\Core\Security\Http\Controllers;

use App\Core\Notifications\InAppNotification;
use App\Core\Notifications\NotificationCategory;
use App\Core\Notifications\Notifier;
use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Services\Entitlements;
use App\Core\Security\DefaultRoles;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Gestion de l'équipe de l'agence : membres, rôles, invitations
 * (CDC §6 — permissions users.invite / users.manage).
 */
class TeamController
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('users.manage'), 403);

        $tenant = app(TenantContext::class)->tenant();

        $members = $tenant->users()
            ->orderBy('name')
            ->get()
            ->map(fn (User $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'is_owner' => (bool) $member->getRelationValue('pivot')->is_owner,
                // Le team id spatie est positionné par le middleware tenant.
                'roles' => $member->getRoleNames()->values(),
            ]);

        return Inertia::render('team/Index', [
            'members' => $members,
            'assignableRoles' => $this->assignableRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'role' => ['required', Rule::in($this->assignableRoles())],
        ]);

        $tenant = app(TenantContext::class)->tenant();

        // Quota « utilisateurs » du plan (phase 8), avant toute création de compte.
        app(Entitlements::class)->ensureAvailable(Quota::Users, 1, $tenant);

        $member = User::query()->where('email', $validated['email'])->first();

        if ($member === null) {
            if (empty($validated['password'])) {
                throw ValidationException::withMessages([
                    'password' => 'Un mot de passe est requis pour créer un nouveau compte.',
                ]);
            }

            $member = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $member->forceFill(['email_verified_at' => now()])->save();
        }

        if ($member->belongsToTenant($tenant)) {
            throw ValidationException::withMessages([
                'email' => 'Cet utilisateur est déjà membre de l\'agence.',
            ]);
        }

        $tenant->users()->attach($member, ['is_owner' => false]);
        $member->syncRoles([$validated['role']]);

        app(Notifier::class)->send($member, new InAppNotification(
            NotificationCategory::Team, "Vous avez rejoint l'agence {$tenant->name}", "Rôle : {$validated['role']}", '/dashboard', 'success', $tenant->id, $request->user()->name,
        ));

        return back()->with('success', 'Collaborateur ajouté à l\'agence.');
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage'), 403);

        $tenant = app(TenantContext::class)->tenant();
        abort_unless($member->belongsToTenant($tenant), 404);

        // Le propriétaire de l'agence ne peut être modifié que par lui-même.
        if ($member->ownsTenant($tenant) && ! $request->user()->is($member)) {
            abort(403, 'Seul le propriétaire peut modifier son propre rôle.');
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in($this->assignableRoles())],
        ]);

        $member->syncRoles([$validated['role']]);

        app(Notifier::class)->send($member, new InAppNotification(
            NotificationCategory::Team, "Votre rôle dans {$tenant->name} a changé", "Nouveau rôle : {$validated['role']}", null, 'info', $tenant->id, $request->user()->name,
        ));

        return back()->with('success', 'Rôle mis à jour.');
    }

    public function destroy(Request $request, User $member): RedirectResponse
    {
        abort_unless($request->user()->can('users.manage'), 403);

        $tenant = app(TenantContext::class)->tenant();
        abort_unless($member->belongsToTenant($tenant), 404);

        if ($member->ownsTenant($tenant)) {
            abort(403, 'Le propriétaire de l\'agence ne peut pas être retiré.');
        }

        if ($request->user()->is($member)) {
            abort(403, 'Vous ne pouvez pas vous retirer vous-même.');
        }

        $member->syncRoles([]);
        $tenant->users()->detach($member);

        return back()->with('success', 'Collaborateur retiré de l\'agence.');
    }

    /**
     * Rôles assignables (tous sauf Tenant Owner : la propriété de
     * l'agence passe par le pivot is_owner, pas par un rôle).
     *
     * @return list<string>
     */
    private function assignableRoles(): array
    {
        return array_values(array_filter(
            array_keys(DefaultRoles::map()),
            fn (string $role) => $role !== DefaultRoles::TENANT_OWNER,
        ));
    }
}
