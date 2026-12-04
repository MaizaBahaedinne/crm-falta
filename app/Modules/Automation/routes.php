<?php

declare(strict_types=1);

use App\Modules\Automation\Http\Controllers\AutomationRulesController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'tenant', 'feature:automation'])
    ->prefix('automation')
    ->name('automation.')
    ->group(function (): void {
        Route::get('/', [AutomationRulesController::class, 'index'])->name('index');
        Route::post('rules', [AutomationRulesController::class, 'store'])->name('rules.store');
        Route::put('rules/{rule}', [AutomationRulesController::class, 'update'])->name('rules.update');
        Route::delete('rules/{rule}', [AutomationRulesController::class, 'destroy'])->name('rules.destroy');
    });
