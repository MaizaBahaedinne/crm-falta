<?php

declare(strict_types=1);

use App\Modules\Events\Http\Controllers\ConceptsController;
use App\Modules\Events\Http\Controllers\EventChecklistsController;
use App\Modules\Events\Http\Controllers\EventResourcesController;
use App\Modules\Events\Http\Controllers\EventsController;
use App\Modules\Events\Http\Controllers\EventStaffController;
use App\Modules\Events\Http\Controllers\EventStatusController;
use App\Modules\Events\Http\Controllers\EventVendorsController;
use App\Modules\Events\Http\Controllers\ResourcesController;
use Illuminate\Support\Facades\Route;

/*
 * Routes du module Events — toutes derrière le middleware "tenant".
 */
Route::middleware(['web', 'auth', 'verified', 'tenant'])
    ->name('events.')
    ->group(function (): void {
        // Catalogue des concepts
        Route::get('concepts', [ConceptsController::class, 'index'])->name('concepts.index');
        Route::post('concepts', [ConceptsController::class, 'store'])->name('concepts.store');
        Route::put('concepts/{concept}', [ConceptsController::class, 'update'])->name('concepts.update');

        // Événements
        Route::get('events', [EventsController::class, 'index'])->name('index');
        Route::post('events', [EventsController::class, 'store'])->name('store');
        Route::get('events/{event}', [EventsController::class, 'show'])->name('show');
        Route::put('events/{event}', [EventsController::class, 'update'])->name('update');
        Route::delete('events/{event}', [EventsController::class, 'destroy'])->name('destroy');
        Route::patch('events/{event}/status', EventStatusController::class)->name('status');

        // Équipe
        Route::post('events/{event}/staff', [EventStaffController::class, 'store'])->name('staff.store');
        Route::delete('events/{event}/staff/{staff}', [EventStaffController::class, 'destroy'])->name('staff.destroy');

        // Checklists
        Route::post('events/{event}/checklists', [EventChecklistsController::class, 'store'])->name('checklists.store');
        Route::delete('events/{event}/checklists/{checklist}', [EventChecklistsController::class, 'destroy'])->name('checklists.destroy');
        Route::post('events/{event}/checklists/{checklist}/items', [EventChecklistsController::class, 'storeItem'])->name('checklists.items.store');
        Route::patch('events/{event}/checklists/{checklist}/items/{item}', [EventChecklistsController::class, 'toggleItem'])->name('checklists.items.toggle');
        Route::delete('events/{event}/checklists/{checklist}/items/{item}', [EventChecklistsController::class, 'destroyItem'])->name('checklists.items.destroy');

        // Prestataires d'un événement (affectation, coût, notation)
        Route::post('events/{event}/vendors', [EventVendorsController::class, 'store'])->name('vendors.store');
        Route::put('events/{event}/vendors/{prestation}', [EventVendorsController::class, 'update'])->name('vendors.update');
        Route::delete('events/{event}/vendors/{prestation}', [EventVendorsController::class, 'destroy'])->name('vendors.destroy');

        // Ressources (référentiel + réservations)
        Route::get('resources', [ResourcesController::class, 'index'])->name('resources.index');
        Route::post('resources', [ResourcesController::class, 'store'])->name('resources.store');
        Route::put('resources/{resource}', [ResourcesController::class, 'update'])->name('resources.update');
        Route::delete('resources/{resource}', [ResourcesController::class, 'destroy'])->name('resources.destroy');
        Route::post('events/{event}/resources', [EventResourcesController::class, 'store'])->name('resources.reserve');
        Route::delete('events/{event}/resources/{reservation}', [EventResourcesController::class, 'destroy'])->name('resources.release');
    });
