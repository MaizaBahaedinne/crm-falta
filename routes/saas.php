<?php

use App\Core\SaaS\Http\Controllers\SaasDashboardController;
use App\Core\SaaS\Http\Controllers\SaasTenantsController;
use Illuminate\Support\Facades\Route;

/*
 * Espace plateforme — Super Admin SaaS uniquement (CDC §21).
 * Volontairement HORS du middleware "tenant" : on administre la
 * plateforme, pas les données métier des agences.
 */
Route::middleware(['auth', 'verified', 'can:access-saas'])
    ->prefix('saas')
    ->name('saas.')
    ->group(function () {
        Route::get('/', SaasDashboardController::class)->name('dashboard');
        Route::get('tenants', [SaasTenantsController::class, 'index'])->name('tenants.index');
        Route::post('tenants', [SaasTenantsController::class, 'store'])->name('tenants.store');
        Route::patch('tenants/{tenant}/status', [SaasTenantsController::class, 'updateStatus'])->name('tenants.status');
    });
