<?php

declare(strict_types=1);

use App\Modules\Vendors\Http\Controllers\VendorsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified', 'tenant'])
    ->name('vendors.')
    ->group(function (): void {
        Route::get('vendors', [VendorsController::class, 'index'])->name('index');
        Route::post('vendors', [VendorsController::class, 'store'])->name('store');
        Route::put('vendors/{vendor}', [VendorsController::class, 'update'])->name('update');
        Route::delete('vendors/{vendor}', [VendorsController::class, 'destroy'])->name('destroy');
    });
