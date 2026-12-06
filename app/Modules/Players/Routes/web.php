<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Players\Http\Controllers\GuardianLookupController;
use App\Modules\Players\Http\Controllers\GuardianPasswordController;
use App\Modules\Players\Http\Controllers\HealthCertificateController;
use App\Modules\Players\Http\Controllers\KitDeliveryController;
use App\Modules\Players\Http\Controllers\PlayerActivationController;
use App\Modules\Players\Http\Controllers\PlayerAppLoginController;
use App\Modules\Players\Http\Controllers\PlayerController;
use App\Modules\Players\Http\Controllers\PlayerExportController;
use App\Modules\Players\Http\Controllers\PlayerInjuryController;
use App\Modules\Players\Http\Controllers\PlayerSuspensionController;
use App\Modules\Players\Http\Controllers\PlayerTransferController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Players->value])->group(function (): void {
    Route::get('/players', [PlayerController::class, 'index'])->name('players.index');
    Route::get('/players/create', [PlayerController::class, 'create'])->name('players.create');
    Route::post('/players', [PlayerController::class, 'store'])->name('players.store');
    Route::get('/players/export', PlayerExportController::class)->name('players.export');
    Route::get('/players/guardian-lookup', GuardianLookupController::class)->name('players.guardian-lookup');

    Route::get('/players/{player}', [PlayerController::class, 'show'])->name('players.show');
    Route::get('/players/{player}/edit', [PlayerController::class, 'edit'])->name('players.edit');
    Route::put('/players/{player}', [PlayerController::class, 'update'])->name('players.update');

    Route::post('/players/{player}/activate', [PlayerActivationController::class, 'activate'])->name('players.activate');
    Route::post('/players/{player}/reject', [PlayerActivationController::class, 'reject'])->name('players.reject');
    Route::post('/players/{player}/suspend', [PlayerSuspensionController::class, 'suspend'])->name('players.suspend');
    Route::post('/players/{player}/reactivate', [PlayerSuspensionController::class, 'reactivate'])->name('players.reactivate');
    Route::post('/players/{player}/password/reset', GuardianPasswordController::class)->name('players.password.reset');
    Route::post('/players/{player}/app-login', [PlayerAppLoginController::class, 'update'])->name('players.app-login.update');
    Route::post('/players/{player}/app-login/reset', [PlayerAppLoginController::class, 'reset'])->name('players.app-login.reset');
    Route::post('/players/{player}/injury', PlayerInjuryController::class)->name('players.injury.update');

    Route::post('/players/{player}/transfers', [PlayerTransferController::class, 'store'])->name('players.transfers.store');
    Route::patch('/players/{player}/kits/{kitDelivery}', [KitDeliveryController::class, 'update'])
        ->scopeBindings()
        ->name('players.kit.update');

    Route::get('/players/{player}/health-certificate', [HealthCertificateController::class, 'show'])
        ->name('players.health-certificate.show');
    Route::post('/players/{player}/health-certificate/review', [HealthCertificateController::class, 'review'])
        ->name('players.health-certificate.review');
    Route::post('/players/{player}/health-certificate/request-update', [HealthCertificateController::class, 'requestUpdate'])
        ->name('players.health-certificate.request-update');
});
