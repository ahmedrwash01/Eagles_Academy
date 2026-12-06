<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Coaches\Http\Controllers\CoachAccountController;
use App\Modules\Coaches\Http\Controllers\CoachController;
use App\Modules\Coaches\Http\Controllers\CoachesPageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Coaches->value])->group(function (): void {
    Route::get(PageKey::Coaches->uri(), CoachesPageController::class)
        ->name(PageKey::Coaches->routeName());

    Route::get('/coaches/create', [CoachController::class, 'create'])->name('coaches.create');
    Route::post('/coaches', [CoachController::class, 'store'])->name('coaches.store');
    Route::get('/coaches/{coach}/edit', [CoachController::class, 'edit'])->name('coaches.edit');
    Route::put('/coaches/{coach}', [CoachController::class, 'update'])->name('coaches.update');
    Route::delete('/coaches/{coach}', [CoachController::class, 'destroy'])->name('coaches.destroy');

    Route::post('/coaches/{coach}/account', [CoachAccountController::class, 'store'])
        ->name('coaches.account.store');
    Route::post('/coaches/{coach}/password/reset', [CoachAccountController::class, 'resetPassword'])
        ->name('coaches.account.password');
});
