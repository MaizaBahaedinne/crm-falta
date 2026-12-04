<?php

declare(strict_types=1);

use App\Modules\AI\Http\Controllers\EventProposalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'tenant', 'feature:ai'])
    ->prefix('ai')
    ->name('ai.')
    ->group(function (): void {
        Route::get('proposal', [EventProposalController::class, 'index'])->name('proposal');
        Route::post('proposal', [EventProposalController::class, 'generate'])->name('proposal.generate');
    });
