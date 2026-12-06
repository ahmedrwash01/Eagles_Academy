<?php

declare(strict_types=1);

namespace App\Modules\Settings\Routes;

use App\Modules\Settings\Http\Controllers\BranchController;
use App\Modules\Settings\Http\Controllers\BranchSwitchController;
use App\Modules\Settings\Http\Controllers\PaymentAccountsController;
use App\Modules\Settings\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'page:settings'])
    ->prefix('settings')
    ->name('settings.')
    ->group(function (): void {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::put('/academy', [SettingsController::class, 'updateAcademy'])->name('academy.update');
        Route::put('/app', [SettingsController::class, 'updateApp'])->name('app.update');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::patch('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::post('/branches/{branch}/toggle', [BranchController::class, 'toggle'])->name('branches.toggle');
        Route::post('/payment-accounts', [PaymentAccountsController::class, 'store'])->name('payment-accounts.store');
        Route::put('/payment-accounts/{account}', [PaymentAccountsController::class, 'update'])->name('payment-accounts.update');
        Route::post('/payment-accounts/{account}/toggle', [PaymentAccountsController::class, 'toggle'])->name('payment-accounts.toggle');
        Route::post('/payment-accounts/{account}/move', [PaymentAccountsController::class, 'move'])->name('payment-accounts.move');
        Route::delete('/payment-accounts/{account}', [PaymentAccountsController::class, 'destroy'])->name('payment-accounts.destroy');
    });

Route::middleware(['web', 'auth'])
    ->post('/branch/switch', BranchSwitchController::class)
    ->name('branch.switch');
