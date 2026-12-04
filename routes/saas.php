<?php

use App\Core\SaaS\Http\Controllers\SaasDashboardController;
use App\Core\SaaS\Http\Controllers\SaasInvoicesController;
use App\Core\SaaS\Http\Controllers\SaasPlansController;
use App\Core\SaaS\Http\Controllers\SaasTenantsController;
use App\Core\SaaS\Http\Controllers\SaasUsersController;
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
        Route::get('tenants/{tenant}', [SaasTenantsController::class, 'show'])->name('tenants.show');
        Route::post('tenants/{tenant}/plan', [SaasTenantsController::class, 'changePlan'])->name('tenants.plan');
        Route::post('tenants/{tenant}/trial', [SaasTenantsController::class, 'extendTrial'])->name('tenants.trial');
        Route::post('tenants/{tenant}/cancel', [SaasTenantsController::class, 'cancel'])->name('tenants.cancel');

        // Utilisateurs de la plateforme (phase 8b)
        Route::get('users', [SaasUsersController::class, 'index'])->name('users.index');
        Route::post('users', [SaasUsersController::class, 'store'])->name('users.store');
        Route::get('users/{user}', [SaasUsersController::class, 'show'])->name('users.show');
        Route::post('users/{user}/suspend', [SaasUsersController::class, 'suspend'])->name('users.suspend');
        Route::post('users/{user}/reactivate', [SaasUsersController::class, 'reactivate'])->name('users.reactivate');
        Route::post('users/{user}/password-reset', [SaasUsersController::class, 'sendPasswordReset'])->middleware('throttle:6,1')->name('users.password-reset');
        Route::post('users/{user}/verify-email', [SaasUsersController::class, 'verifyEmail'])->name('users.verify-email');
        Route::post('users/{user}/two-factor-reset', [SaasUsersController::class, 'resetTwoFactor'])->name('users.two-factor-reset');
        Route::post('users/{user}/sessions/revoke', [SaasUsersController::class, 'revokeSessions'])->name('users.sessions.revoke');
        Route::post('users/{user}/super-admin', [SaasUsersController::class, 'superAdmin'])->name('users.super-admin');
        Route::post('users/{user}/memberships', [SaasUsersController::class, 'addMembership'])->name('users.memberships.store');
        Route::put('users/{user}/memberships/{tenant}', [SaasUsersController::class, 'updateMembership'])->name('users.memberships.update');
        Route::delete('users/{user}/memberships/{tenant}', [SaasUsersController::class, 'removeMembership'])->name('users.memberships.destroy');

        // Plans commerciaux (phase 8)
        Route::get('plans', [SaasPlansController::class, 'index'])->name('plans.index');
        Route::post('plans', [SaasPlansController::class, 'store'])->name('plans.store');
        Route::put('plans/{plan}', [SaasPlansController::class, 'update'])->name('plans.update');

        // Facturation SaaS et suivi des paiements (phase 8)
        Route::get('invoices', [SaasInvoicesController::class, 'index'])->name('invoices.index');
        Route::post('invoices/{invoice}/pay', [SaasInvoicesController::class, 'markPaid'])->name('invoices.pay');
        Route::post('invoices/{invoice}/void', [SaasInvoicesController::class, 'void'])->name('invoices.void');
        Route::get('invoices/{invoice}/pdf', [SaasInvoicesController::class, 'pdf'])->name('invoices.pdf');
    });
