<?php

use App\Core\Security\Http\Controllers\TeamController;
use App\Core\Tenancy\Http\Controllers\SwitchTenantController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

// Routes métier : toujours derrière le middleware "tenant"
// (résolution serveur du tenant courant + scoping des permissions).
Route::middleware(['auth', 'verified', 'tenant'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Équipe de l'agence (users.manage)
    Route::get('team', [TeamController::class, 'index'])->name('team.index');
    Route::post('team', [TeamController::class, 'store'])->name('team.store');
    Route::put('team/{member}', [TeamController::class, 'update'])->name('team.update');
    Route::delete('team/{member}', [TeamController::class, 'destroy'])->name('team.destroy');
});

// Changement d'agence (hors middleware tenant : l'utilisateur peut être
// membre de plusieurs tenants) — l'appartenance est re-vérifiée côté serveur.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('tenant/switch', SwitchTenantController::class)->name('tenant.switch');
});

require __DIR__.'/settings.php';
require __DIR__.'/saas.php';
