<?php

declare(strict_types=1);

namespace App\Core\Notifications;

use App\Core\Shared\BulkOperation;
use App\Core\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * Point d'entrée unique pour émettre une notification interne.
 *
 * - L'auteur de l'action n'est jamais notifié de sa propre action.
 * - Les comptes suspendus et les non-membres de l'agence sont écartés.
 * - Une erreur d'envoi (push, etc.) ne fait jamais échouer l'action métier.
 * - Rien n'est émis pendant une opération de masse (import) : celle-ci
 *   envoie son propre récapitulatif une fois terminée.
 */
class Notifier
{
    /**
     * @param  User|iterable<User|null>|null  $recipients
     */
    public function send(User|iterable|null $recipients, InAppNotification $notification): void
    {
        if (BulkOperation::mutesNotifications()) {
            return;
        }

        $actor = Auth::user();
        $tenant = $notification->tenantId !== null ? Tenant::query()->find($notification->tenantId) : null;

        $users = Collection::wrap($recipients instanceof User ? [$recipients] : ($recipients ?? []))
            ->filter(fn ($u) => $u instanceof User)
            ->unique(fn (User $u) => $u->getKey())
            ->reject(fn (User $u) => $actor instanceof User && $actor->is($u))
            ->reject(fn (User $u) => $u->isSuspended())
            ->filter(fn (User $u) => $tenant === null || $u->belongsToTenant($tenant))
            ->values();

        if ($users->isEmpty()) {
            return;
        }

        try {
            Notification::send($users, $notification);
        } catch (Throwable $e) {
            Log::warning('Notification interne non délivrée', ['title' => $notification->title, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Membres actifs d'une agence disposant d'une permission (mode teams spatie).
     *
     * @return Collection<int, User>
     */
    public function membersWithPermission(int $tenantId, string $permission): Collection
    {
        $tenant = Tenant::query()->find($tenantId);

        if ($tenant === null) {
            return collect();
        }

        $registrar = app(PermissionRegistrar::class);
        $previous = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($tenantId);

        try {
            // Instances fraîches : les rôles chargés le sont pour cette agence seulement.
            return $tenant->users()->get()
                ->filter(fn (User $user): bool => $user->hasPermissionTo($permission))
                ->values();
        } finally {
            $registrar->setPermissionsTeamId($previous);
        }
    }

    /** @return Collection<int, User> */
    public function owners(Tenant $tenant): Collection
    {
        return $tenant->users()->wherePivot('is_owner', true)->get();
    }
}
