<?php

declare(strict_types=1);

use App\Modules\CRM\Http\Controllers\ClientContactsController;
use App\Modules\CRM\Http\Controllers\ClientsController;
use App\Modules\CRM\Http\Controllers\ClientsExportController;
use App\Modules\CRM\Http\Controllers\ImportsController;
use App\Modules\CRM\Http\Controllers\LeadsController;
use App\Modules\CRM\Http\Controllers\PipelineController;
use Illuminate\Support\Facades\Route;

/*
 * Routes du module CRM — toutes derrière le middleware "tenant".
 */
Route::middleware(['web', 'auth', 'verified', 'tenant'])
    ->prefix('crm')
    ->name('crm.')
    ->group(function (): void {
        // Clients
        Route::get('clients/export', ClientsExportController::class)->name('clients.export');
        Route::get('clients', [ClientsController::class, 'index'])->name('clients.index');
        Route::post('clients', [ClientsController::class, 'store'])->name('clients.store');
        Route::get('clients/{client}', [ClientsController::class, 'show'])->name('clients.show');
        Route::put('clients/{client}', [ClientsController::class, 'update'])->name('clients.update');
        Route::delete('clients/{client}', [ClientsController::class, 'destroy'])->name('clients.destroy');

        // Contacts d'un client
        Route::post('clients/{client}/contacts', [ClientContactsController::class, 'store'])->name('clients.contacts.store');
        Route::put('clients/{client}/contacts/{contact}', [ClientContactsController::class, 'update'])->name('clients.contacts.update');
        Route::delete('clients/{client}/contacts/{contact}', [ClientContactsController::class, 'destroy'])->name('clients.contacts.destroy');

        // Prospects
        Route::get('leads', [LeadsController::class, 'index'])->name('leads.index');
        Route::post('leads', [LeadsController::class, 'store'])->name('leads.store');
        Route::put('leads/{lead}', [LeadsController::class, 'update'])->name('leads.update');
        Route::delete('leads/{lead}', [LeadsController::class, 'destroy'])->name('leads.destroy');
        Route::post('leads/{lead}/convert', [LeadsController::class, 'convert'])->name('leads.convert');

        // Imports CSV (clients, prospects)
        Route::get('imports', [ImportsController::class, 'index'])->name('imports.index');
        Route::post('imports', [ImportsController::class, 'store'])->middleware('throttle:20,1')->name('imports.store');
        Route::get('imports/template/{entity}', [ImportsController::class, 'template'])->name('imports.template');
        Route::get('imports/{import}', [ImportsController::class, 'show'])->name('imports.show');
        Route::put('imports/{import}', [ImportsController::class, 'analyse'])->middleware('throttle:30,1')->name('imports.analyse');
        Route::post('imports/{import}/run', [ImportsController::class, 'run'])->name('imports.run');
        Route::get('imports/{import}/rejected', [ImportsController::class, 'rejected'])->name('imports.rejected');
        Route::delete('imports/{import}', [ImportsController::class, 'destroy'])->name('imports.destroy');

        // Pipeline / opportunités
        Route::get('pipeline', [PipelineController::class, 'index'])->name('pipeline.index');
        Route::post('opportunities', [PipelineController::class, 'store'])->name('opportunities.store');
        Route::put('opportunities/{opportunity}', [PipelineController::class, 'update'])->name('opportunities.update');
        Route::patch('opportunities/{opportunity}/move', [PipelineController::class, 'move'])->name('opportunities.move');
        Route::delete('opportunities/{opportunity}', [PipelineController::class, 'destroy'])->name('opportunities.destroy');
    });
