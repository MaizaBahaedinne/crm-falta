<?php

declare(strict_types=1);

use App\Modules\Finance\Http\Controllers\ExpensesController;
use App\Modules\Finance\Http\Controllers\InvoicesController;
use App\Modules\Finance\Http\Controllers\QuotesController;
use Illuminate\Support\Facades\Route;

/*
 * Routes du module Finance — toutes derrière le middleware "tenant".
 * Volontairement AUCUNE route de suppression pour devis envoyés,
 * factures et paiements (CDC §17 : données financières conservées).
 */
Route::middleware(['web', 'auth', 'verified', 'tenant', 'feature:finance'])
    ->prefix('finance')
    ->name('finance.')
    ->group(function (): void {
        // Devis
        Route::get('quotes', [QuotesController::class, 'index'])->name('quotes.index');
        Route::post('quotes', [QuotesController::class, 'store'])->name('quotes.store');
        Route::get('quotes/{quote}', [QuotesController::class, 'show'])->name('quotes.show');
        Route::put('quotes/{quote}', [QuotesController::class, 'update'])->name('quotes.update');
        Route::patch('quotes/{quote}/status', [QuotesController::class, 'changeStatus'])->name('quotes.status');
        Route::post('quotes/{quote}/version', [QuotesController::class, 'newVersion'])->name('quotes.version');
        Route::post('quotes/{quote}/invoice', [QuotesController::class, 'toInvoice'])->name('quotes.invoice');
        Route::get('quotes/{quote}/pdf', [QuotesController::class, 'pdf'])->name('quotes.pdf');

        // Factures
        Route::get('invoices', [InvoicesController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [InvoicesController::class, 'show'])->name('invoices.show');
        Route::patch('invoices/{invoice}/issue', [InvoicesController::class, 'issue'])->name('invoices.issue');
        Route::post('invoices/{invoice}/payments', [InvoicesController::class, 'recordPayment'])->name('invoices.payments');
        Route::post('invoices/{invoice}/credit-note', [InvoicesController::class, 'creditNote'])->name('invoices.credit-note');
        Route::get('invoices/{invoice}/pdf', [InvoicesController::class, 'pdf'])->name('invoices.pdf');

        // Dépenses
        Route::get('expenses', [ExpensesController::class, 'index'])->name('expenses.index');
        Route::post('expenses', [ExpensesController::class, 'store'])->name('expenses.store');
        Route::put('expenses/{expense}', [ExpensesController::class, 'update'])->name('expenses.update');
        Route::delete('expenses/{expense}', [ExpensesController::class, 'destroy'])->name('expenses.destroy');
    });
