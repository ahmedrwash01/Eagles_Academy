<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Lineup\Http\Controllers\FormationController;
use App\Modules\Lineup\Http\Controllers\LineupController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Lineup->value])->group(function (): void {
    Route::get(PageKey::Lineup->uri(), [LineupController::class, 'index'])->name(PageKey::Lineup->routeName());
    Route::post('/lineup/formations', [FormationController::class, 'store'])->name('lineup.formations.store');
    Route::delete('/lineup/formations/{formation}', [FormationController::class, 'destroy'])->name('lineup.formations.destroy');
    Route::get('/lineup/{fixture}', [LineupController::class, 'show'])->name('lineup.show');
    Route::put('/lineup/{fixture}', [LineupController::class, 'update'])->name('lineup.update');
});
