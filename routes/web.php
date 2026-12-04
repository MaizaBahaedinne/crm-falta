<?php

use App\Core\Notifications\Http\Controllers\NotificationsController;
use App\Core\SaaS\Http\Controllers\OnboardingController;
use App\Core\SaaS\Http\Controllers\SubscriptionController;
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

    // Abonnement de l'agence (settings.manage) — phase 8
    Route::get('subscription', [SubscriptionController::class, 'show'])->name('subscription.show');
    Route::post('subscription/plan', [SubscriptionController::class, 'changePlan'])->name('subscription.plan');
    Route::get('subscription/invoices/{invoice}/pdf', [SubscriptionController::class, 'invoicePdf'])->name('subscription.invoices.pdf');
    Route::post('onboarding/dismiss', [OnboardingController::class, 'dismissChecklist'])->name('onboarding.dismiss');
});

// Changement d'agence (hors middleware tenant : l'utilisateur peut être
// membre de plusieurs tenants) — l'appartenance est re-vérifiée côté serveur.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('tenant/switch', SwitchTenantController::class)->name('tenant.switch');

    // Onboarding : création de l'agence d'un compte qui n'en a pas (phase 8)
    Route::get('onboarding', [OnboardingController::class, 'create'])->name('onboarding.create');
    Route::post('onboarding', [OnboardingController::class, 'store'])->middleware('throttle:5,1')->name('onboarding.store');
});

// Centre de notifications interne : agence active résolue si le compte en a
// une (barre latérale complète), sans l'exiger (Super Admin sans agence).
Route::middleware(['auth', 'verified', 'tenant:optional'])->group(function () {
    Route::get('notifications', [NotificationsController::class, 'index'])->name('notifications.index');
    Route::get('notifications/feed', [NotificationsController::class, 'feed'])->middleware('throttle:120,1')->name('notifications.feed');
    Route::post('notifications/read-all', [NotificationsController::class, 'readAll'])->name('notifications.read-all');
    Route::get('notifications/{id}/open', [NotificationsController::class, 'open'])->name('notifications.open');
    Route::post('notifications/{id}/read', [NotificationsController::class, 'read'])->name('notifications.read');
    Route::delete('notifications/{id}', [NotificationsController::class, 'destroy'])->name('notifications.destroy');
    Route::get('settings/notifications', [NotificationsController::class, 'preferences'])->name('notifications.preferences');
    Route::put('settings/notifications', [NotificationsController::class, 'updatePreferences'])->name('notifications.preferences.update');
});

require __DIR__.'/settings.php';
require __DIR__.'/saas.php';
