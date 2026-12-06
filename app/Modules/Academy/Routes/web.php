<?php

declare(strict_types=1);

use App\Modules\Academy\Http\Controllers\CompetitionController;
use App\Modules\Academy\Http\Controllers\TeamController;
use App\Modules\Access\Enums\PageKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Coaches->value])->group(function (): void {
    Route::get('/teams/create', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
    Route::delete('/teams/{team}', [TeamController::class, 'destroy'])->name('teams.destroy');

    Route::post('/competitions', [CompetitionController::class, 'store'])->name('competitions.store');
});
