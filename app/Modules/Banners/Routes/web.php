<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Banners\Http\Controllers\AdPaymentController;
use App\Modules\Banners\Http\Controllers\BannerController;
use App\Modules\Banners\Http\Controllers\BannerOrderController;
use App\Modules\Banners\Http\Controllers\BannerVisibilityController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Banners->value])
    ->prefix('banners')
    ->name('banners.')
    ->group(function (): void {
        Route::get('/', [BannerController::class, 'index'])->name('index');
        Route::post('/', [BannerController::class, 'store'])->name('store');
        Route::put('/{banner}', [BannerController::class, 'update'])->name('update');
        Route::delete('/{banner}', [BannerController::class, 'destroy'])->name('destroy');
        Route::post('/{banner}/visibility', BannerVisibilityController::class)->name('visibility');
        Route::post('/{banner}/move', BannerOrderController::class)->name('move');
        Route::post('/{banner}/ad-payment', [AdPaymentController::class, 'store'])->name('ad-payment');
    });
