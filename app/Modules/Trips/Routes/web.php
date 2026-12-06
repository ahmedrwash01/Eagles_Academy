<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Trips\Http\Controllers\TripCancellationController;
use App\Modules\Trips\Http\Controllers\TripController;
use App\Modules\Trips\Http\Controllers\TripPublicationController;
use App\Modules\Trips\Http\Controllers\TripRegistrantController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Content->value])
    ->prefix('content/trips')
    ->name('content.trips.')
    ->group(function (): void {
        Route::get('/', [TripController::class, 'index'])->name('index');
        Route::post('/', [TripController::class, 'store'])->name('store');
        Route::put('/{trip}', [TripController::class, 'update'])->name('update');
        Route::delete('/{trip}', [TripController::class, 'destroy'])->name('destroy');
        Route::post('/{trip}/unpublish', [TripPublicationController::class, 'unpublish'])->name('unpublish');
        Route::post('/{trip}/cancel', TripCancellationController::class)->name('cancel');

        Route::post('/{trip}/registrants', [TripRegistrantController::class, 'store'])->name('registrants.store');
        Route::delete('/{trip}/registrants/{registration}', [TripRegistrantController::class, 'destroy'])->name('registrants.destroy');
        Route::get('/{trip}/registrants/export', [TripRegistrantController::class, 'export'])->name('registrants.export');
    });
