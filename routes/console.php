<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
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
