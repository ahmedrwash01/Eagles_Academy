<?php

declare(strict_types=1);

namespace App\Modules\Access\Routes;

use App\Modules\Access\Http\Controllers\ChangePasswordController;
use App\Modules\Access\Http\Controllers\UserActivityController;
use App\Modules\Access\Http\Controllers\UserController;
use App\Modules\Access\Http\Controllers\UserPagesController;
use App\Modules\Access\Http\Controllers\UserPasswordController;
use App\Modules\Access\Http\Controllers\UserStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'page:users'])
    ->prefix('users')
    ->name('users.')
    ->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::patch('/{user}', [UserController::class, 'update'])->name('update');
        Route::put('/{user}/pages', UserPagesController::class)->name('pages');
        Route::post('/{user}/reset-password', UserPasswordController::class)->middleware('throttle:password-reset')->name('reset-password');
        Route::post('/{user}/suspend', [UserStatusController::class, 'suspend'])->name('suspend');
        Route::post('/{user}/reactivate', [UserStatusController::class, 'reactivate'])->name('reactivate');
        Route::get('/{user}/activity', UserActivityController::class)->name('activity');
    });

Route::middleware(['web', 'auth'])
    ->prefix('account/password')
    ->name('account.password.')
    ->group(function (): void {
        Route::get('/', [ChangePasswordController::class, 'edit'])->name('edit');
        Route::put('/', [ChangePasswordController::class, 'update'])->name('update');
    });
