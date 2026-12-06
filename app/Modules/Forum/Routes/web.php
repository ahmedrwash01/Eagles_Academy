<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Forum\Http\Controllers\ForumEventController;
use App\Modules\Forum\Http\Controllers\ForumEventStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Content->value])
    ->prefix('content/forum')
    ->name('content.forum.')
    ->group(function (): void {
        Route::get('/', [ForumEventController::class, 'index'])->name('index');
        Route::post('/', [ForumEventController::class, 'store'])->name('store');
        Route::put('/{event}', [ForumEventController::class, 'update'])->name('update');
        Route::delete('/{event}', [ForumEventController::class, 'destroy'])->name('destroy');
        Route::post('/{event}/unpublish', [ForumEventStatusController::class, 'unpublish'])->name('unpublish');
        Route::post('/{event}/cancel', [ForumEventStatusController::class, 'cancel'])->name('cancel');
    });
