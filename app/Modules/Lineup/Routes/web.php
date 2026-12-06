<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Lineup\Http\Controllers\LineupController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Lineup->value])->group(function (): void {
    Route::get(PageKey::Lineup->uri(), [LineupController::class, 'index'])->name(PageKey::Lineup->routeName());
    Route::get('/lineup/{fixture}', [LineupController::class, 'show'])->name('lineup.show');
    Route::put('/lineup/{fixture}', [LineupController::class, 'update'])->name('lineup.update');
});
