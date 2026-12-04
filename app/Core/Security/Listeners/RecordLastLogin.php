<?php

declare(strict_types=1);

namespace App\Core\Security\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

/** Trace la dernière connexion (affichée dans l'administration des comptes). */
class RecordLastLogin
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ])->saveQuietly();
    }
}
