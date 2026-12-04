<?php

declare(strict_types=1);

use App\Modules\Pwa\Http\Controllers\OfflineDataController;
use App\Modules\Pwa\Http\Controllers\PushSubscriptionsController;
use App\Modules\Pwa\Http\Controllers\SyncController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'tenant'])
    ->prefix('pwa')
    ->name('pwa.')
    ->group(function (): void {
        Route::get('offline-data', OfflineDataController::class)->name('offline-data');
        Route::post('sync', SyncController::class)->middleware('throttle:30,1')->name('sync');
    });

// Abonnements push : par utilisateur/appareil, indépendants de l'agence active.
Route::middleware(['web', 'auth', 'verified'])
    ->prefix('pwa')
    ->name('pwa.')
    ->group(function (): void {
        Route::post('push-subscriptions', [PushSubscriptionsController::class, 'store'])->name('push.store');
        Route::delete('push-subscriptions', [PushSubscriptionsController::class, 'destroy'])->name('push.destroy');
    });
