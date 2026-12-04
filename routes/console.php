<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Planification (cron serveur requis : * * * * * php artisan schedule:run)
 */

// Campagnes programmées arrivées à échéance
Schedule::command('campaigns:dispatch-due')->everyMinute()->withoutOverlapping();

// Traitement de la file "database" sans worker permanent : le scheduler
// vide la file chaque minute (suffisant tant que Redis/Horizon ne sont
// pas réintroduits).
Schedule::command('queue:work database --stop-when-empty --max-time=50')
    ->everyMinute()
    ->withoutOverlapping();

// Déclencheurs planifiés du moteur d'automatisation (J-7, retards, reprises)
Schedule::command('automation:scan')->dailyAt('07:00');

// Abonnements SaaS : fins d'essai, renouvellements + factures, retards
Schedule::command('notifications:scan')->dailyAt('07:30')->withoutOverlapping();

Schedule::command('saas:billing')->dailyAt('06:00')->withoutOverlapping();

// Supervision : preuve de vie du planificateur (tableau de bord SaaS)
Schedule::call(fn () => Cache::forever('saas:scheduler_heartbeat', now()->toIso8601String()))
    ->name('saas-heartbeat')
    ->everyMinute();
