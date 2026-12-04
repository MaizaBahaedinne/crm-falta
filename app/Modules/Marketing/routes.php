<?php

declare(strict_types=1);

use App\Modules\Marketing\Http\Controllers\CampaignsController;
use App\Modules\Marketing\Http\Controllers\SubscribersController;
use App\Modules\Marketing\Http\Controllers\TemplatesController;
use App\Modules\Marketing\Http\Controllers\UnsubscribeController;
use Illuminate\Support\Facades\Route;

/*
 * Routes du module Marketing. La désinscription est PUBLIQUE (lien
 * email) ; tout le reste est derrière le middleware "tenant".
 */
Route::middleware('web')
    ->get('unsubscribe/{subscriber}/{token}', UnsubscribeController::class)
    ->name('marketing.unsubscribe');

Route::middleware(['web', 'auth', 'verified', 'tenant', 'feature:marketing'])
    ->prefix('marketing')
    ->name('marketing.')
    ->group(function (): void {
        Route::get('subscribers', [SubscribersController::class, 'index'])->name('subscribers.index');
        Route::post('subscribers', [SubscribersController::class, 'store'])->name('subscribers.store');
        Route::post('subscribers/sync', [SubscribersController::class, 'sync'])->name('subscribers.sync');
        Route::patch('subscribers/{subscriber}/unsubscribe', [SubscribersController::class, 'unsubscribe'])->name('subscribers.unsubscribe');

        Route::get('templates', [TemplatesController::class, 'index'])->name('templates.index');
        Route::post('templates', [TemplatesController::class, 'store'])->name('templates.store');
        Route::put('templates/{template}', [TemplatesController::class, 'update'])->name('templates.update');
        Route::delete('templates/{template}', [TemplatesController::class, 'destroy'])->name('templates.destroy');

        Route::get('campaigns', [CampaignsController::class, 'index'])->name('campaigns.index');
        Route::post('campaigns', [CampaignsController::class, 'store'])->name('campaigns.store');
        Route::get('campaigns/{campaign}', [CampaignsController::class, 'show'])->name('campaigns.show');
        Route::post('campaigns/{campaign}/send', [CampaignsController::class, 'send'])->name('campaigns.send');
        Route::patch('campaigns/{campaign}/cancel', [CampaignsController::class, 'cancel'])->name('campaigns.cancel');
    });
