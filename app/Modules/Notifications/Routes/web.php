<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Notifications\Http\Controllers\AudiencePreviewController;
use App\Modules\Notifications\Http\Controllers\NotificationActionController;
use App\Modules\Notifications\Http\Controllers\NotificationController;
use App\Modules\Notifications\Http\Controllers\RuleSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Notifications->value])
    ->prefix('notifications')
    ->name('notifications.')
    ->group(function (): void {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/', [NotificationController::class, 'store'])
            ->middleware('throttle:manual-notifications')
            ->name('store');
        Route::get('/audience-preview', AudiencePreviewController::class)->name('audience-preview');
        Route::get('/{notification}', [NotificationController::class, 'show'])->name('show');
        Route::post('/{notification}/cancel', [NotificationActionController::class, 'cancel'])->name('cancel');
        Route::post('/{notification}/retry', [NotificationActionController::class, 'retry'])->name('retry');

        Route::patch('/rules/{key}', [RuleSettingsController::class, 'update'])->name('rules.update');
        Route::put('/rules/{key}/template', [RuleSettingsController::class, 'template'])->name('rules.template');
        Route::delete('/rules/{key}/template', [RuleSettingsController::class, 'reset'])->name('rules.reset');
    });
