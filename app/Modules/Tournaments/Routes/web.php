<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Tournaments\Http\Controllers\CompetitionController;
use App\Modules\Tournaments\Http\Controllers\ResultController;
use App\Modules\Tournaments\Http\Controllers\StandingsController;
use App\Modules\Tournaments\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Content->value])
    ->prefix('content/tournaments')
    ->name('content.tournaments.')
    ->group(function (): void {
        Route::get('/', [CompetitionController::class, 'index'])->name('index');
        Route::post('/', [CompetitionController::class, 'store'])->name('store');
        Route::put('/{competition}', [CompetitionController::class, 'update'])->name('update');
        Route::delete('/{competition}', [CompetitionController::class, 'destroy'])->name('destroy');

        Route::put('/{competition}/standings', [StandingsController::class, 'update'])->name('standings.update');
        Route::post('/{competition}/standings/sync', [StandingsController::class, 'sync'])->name('standings.sync');

        Route::put('/{competition}/results/{fixture}', [ResultController::class, 'update'])->name('results.update');

        Route::post('/{competition}/transfers', [TransferController::class, 'store'])->name('transfers.store');
        Route::delete('/{competition}/transfers/{transfer}', [TransferController::class, 'destroy'])->name('transfers.destroy');
    });
