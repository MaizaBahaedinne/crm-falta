<?php

declare(strict_types=1);

namespace App\Modules\Pwa;

use Illuminate\Support\ServiceProvider;

/**
 * Module PWA (CDC §15) : données hors ligne explicitement autorisées,
 * synchronisation différée avec gestion des conflits, abonnements Web Push.
 * Dépendance unidirectionnelle : Pwa → Events.
 */
class PwaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
