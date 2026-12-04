<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Notifications\InAppNotification;
use App\Core\Notifications\NotificationCategory;
use App\Core\Notifications\Notifier;
use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Services\Entitlements;
use App\Core\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Administration globale des comptes par le Super Admin (CDC §21, phase 8b).
 * Toutes les actions sont journalisées dans le log d'activité « saas ».
 *
 * Garde-fous : un Super Admin n'agit jamais sur son propre accès, la
 * plateforme garde toujours au moins un Super Admin actif, et le
 * propriétaire d'une agence ne peut pas en être retiré.
 */
class UserAdministration
{
    public function __construct(private readonly Entitlements $entitlements) {}

    /**
     * Crée un compte, éventuellement rattaché à une agence avec un rôle.
     * Sans mot de passe fourni, un lien de définition est envoyé par email.
     */
    public function create(User $actor, string $name, string $email, ?string $password, ?Tenant $tenant, ?string $role): User
    {
        if ($tenant !== null) {
            $this->entitlements->ensureAvailable(Quota::Users, 1, $tenant);
        }

        $user = DB::transaction(function () use ($name, $email, $password, $tenant, $role): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password ?? Str::password(32),
            ]);
            // Compte créé par la plateforme : l'adresse est considérée comme validée.
            $user->forceFill(['email_verified_at' => now()])->save();

            if ($tenant !== null && $role !== null) {
                $tenant->users()->attach($user, ['is_owner' => false]);
                $this->syncRoleIn($user, $tenant, $role);
            }

            return $user;
        });

        $this->log($actor, $user, 'created', 'Compte créé'.($tenant ? " (agence {$tenant->name}, rôle {$role})" : ''));

        if ($password === null) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return $user;
    }

    public function suspend(User $actor, User $user, ?string $reason): void
    {
        $this->guardNotSelf($actor, $user, 'Vous ne pouvez pas suspendre votre propre compte.');

        if ($user->isSuperAdmin()) {
            $this->guardOtherActiveSuperAdmin($user);
        }

        $user->forceFill(['suspended_at' => now(), 'suspension_reason' => $reason])->save();
        $this->endSessions($user);

        $this->log($actor, $user, 'suspended', 'Compte suspendu'.($reason ? " : {$reason}" : ''));
    }

    public function reactivate(User $actor, User $user): void
    {
        $user->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();

        $this->log($actor, $user, 'reactivated', 'Compte réactivé');
    }

    /** @return string Statut renvoyé par le broker de mots de passe. */
    public function sendPasswordReset(User $actor, User $user): string
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        $this->log($actor, $user, 'password_reset_sent', 'Lien de réinitialisation du mot de passe envoyé');

        return $status;
    }

    public function markEmailVerified(User $actor, User $user): void
    {
        if ($user->hasVerifiedEmail()) {
            return;
        }

        $user->markEmailAsVerified();

        $this->log($actor, $user, 'email_verified', 'Adresse email marquée comme vérifiée');
    }

    /** Désactive la double authentification (utilisateur ayant perdu son appareil). */
    public function resetTwoFactor(User $actor, User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $this->log($actor, $user, 'two_factor_reset', 'Double authentification désactivée');
    }

    public function revokeSessions(User $actor, User $user): void
    {
        $this->guardNotSelf($actor, $user, 'Utilisez la déconnexion pour votre propre compte.');

        $this->endSessions($user);

        $this->log($actor, $user, 'sessions_revoked', 'Toutes les sessions ont été fermées');
    }

    public function setSuperAdmin(User $actor, User $user, bool $value): void
    {
        $this->guardNotSelf($actor, $user, 'Vous ne pouvez pas modifier vos propres droits Super Admin.');

        if (! $value && $user->isSuperAdmin()) {
            $this->guardOtherActiveSuperAdmin($user);
        }

        if ($value && $user->isSuspended()) {
            throw ValidationException::withMessages(['user' => 'Réactivez d\'abord ce compte.']);
        }

        $user->forceFill(['is_super_admin' => $value])->save();

        $this->log($actor, $user, $value ? 'super_admin_granted' : 'super_admin_revoked', $value ? 'Droits Super Admin accordés' : 'Droits Super Admin retirés');
    }

    public function addToTenant(User $actor, User $user, Tenant $tenant, string $role): void
    {
        if ($user->belongsToTenant($tenant)) {
            throw ValidationException::withMessages(['tenant_id' => 'Cet utilisateur est déjà membre de cette agence.']);
        }

        $this->entitlements->ensureAvailable(Quota::Users, 1, $tenant);

        DB::transaction(function () use ($user, $tenant, $role): void {
            $tenant->users()->attach($user, ['is_owner' => false]);
            $this->syncRoleIn($user, $tenant, $role);
        });

        $this->log($actor, $user, 'tenant_added', "Ajouté à l'agence {$tenant->name} (rôle {$role})");

        app(Notifier::class)->send($user, new InAppNotification(
            NotificationCategory::Team, "Vous avez rejoint l'agence {$tenant->name}", "Rôle : {$role}", '/dashboard', 'success', $tenant->id, $actor->name,
        ));
    }

    public function changeTenantRole(User $actor, User $user, Tenant $tenant, string $role): void
    {
        if (! $user->belongsToTenant($tenant)) {
            throw ValidationException::withMessages(['role' => 'Cet utilisateur n\'est pas membre de cette agence.']);
        }

        if ($user->ownsTenant($tenant)) {
            throw ValidationException::withMessages(['role' => 'Le rôle du propriétaire de l\'agence ne se modifie pas.']);
        }

        $this->syncRoleIn($user, $tenant, $role);

        $this->log($actor, $user, 'tenant_role_changed', "Rôle dans {$tenant->name} : {$role}");

        app(Notifier::class)->send($user, new InAppNotification(
            NotificationCategory::Team, "Votre rôle dans {$tenant->name} a changé", "Nouveau rôle : {$role}", null, 'info', $tenant->id, $actor->name,
        ));
    }

    public function removeFromTenant(User $actor, User $user, Tenant $tenant): void
    {
        if ($user->ownsTenant($tenant)) {
            throw ValidationException::withMessages(['tenant' => 'Le propriétaire ne peut pas être retiré de son agence.']);
        }

        DB::transaction(function () use ($user, $tenant): void {
            $this->syncRoleIn($user, $tenant, null);
            $tenant->users()->detach($user);
        });

        $this->log($actor, $user, 'tenant_removed', "Retiré de l'agence {$tenant->name}");
    }

    /**
     * Rôles assignables (la propriété passe par le pivot is_owner).
     *
     * @return list<string>
     */
    public static function assignableRoles(): array
    {
        return array_values(array_filter(
            array_keys(DefaultRoles::map()),
            fn (string $role) => $role !== DefaultRoles::TENANT_OWNER,
        ));
    }

    /**
     * Rôles d'un ensemble d'utilisateurs, par agence (mode teams spatie).
     *
     * @param  list<int>  $userIds
     * @return array<int, array<int, list<string>>> user_id => tenant_id => rôles
     */
    public static function rolesByTenant(array $userIds): array
    {
        $teamKey = config('permission.column_names.team_foreign_key', 'tenant_id');
        $map = [];

        DB::table(config('permission.table_names.model_has_roles'))
            ->join(config('permission.table_names.roles').' as r', 'r.id', '=', 'role_id')
            ->where('model_type', (new User)->getMorphClass())
            ->whereIn('model_id', $userIds)
            ->get(['model_id', config('permission.table_names.model_has_roles').'.'.$teamKey.' as team_id', 'r.name'])
            ->each(function (object $row) use (&$map): void {
                $map[(int) $row->model_id][(int) $row->team_id][] = (string) $row->name;
            });

        return $map;
    }

    private function syncRoleIn(User $user, Tenant $tenant, ?string $role): void
    {
        $registrar = app(PermissionRegistrar::class);
        $previous = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($tenant->getKey());

        try {
            $user->unsetRelation('roles');
            $user->syncRoles($role === null ? [] : [$role]);
        } finally {
            $registrar->setPermissionsTeamId($previous);
            $user->unsetRelation('roles');
        }
    }

    /** Ferme toutes les sessions (base) et invalide le cookie « se souvenir de moi ». */
    private function endSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->delete();
        }

        $user->setRememberToken(Str::random(60));
        $user->save();
    }

    private function guardNotSelf(User $actor, User $user, string $message): void
    {
        if ($actor->is($user)) {
            throw ValidationException::withMessages(['user' => $message]);
        }
    }

    private function guardOtherActiveSuperAdmin(User $user): void
    {
        $others = User::query()
            ->where('is_super_admin', true)
            ->whereNull('suspended_at')
            ->whereKeyNot($user->getKey())
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages(['user' => 'La plateforme doit conserver au moins un Super Admin actif.']);
        }
    }

    private function log(User $actor, User $user, string $event, string $description): void
    {
        activity('saas')->performedOn($user)->causedBy($actor)->event($event)->log($description);
    }
}
