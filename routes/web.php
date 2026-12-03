<?php

use App\Core\Tenancy\Http\Controllers\SwitchTenantController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

// Routes métier : toujours derrière le middleware "tenant"
// (résolution serveur du tenant courant + scoping des permissions).
Route::middleware(['auth', 'verified', 'tenant'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

// Changement d'agence (hors middleware tenant : l'utilisateur peut être
// membre de plusieurs tenants) — l'appartenance est re-vérifiée côté serveur.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('tenant/switch', SwitchTenantController::class)->name('tenant.switch');
});

require __DIR__.'/settings.php';
require __DIR__.'/saas.php';
