<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Training\Http\Controllers\BulkCancelSessionsController;
use App\Modules\Training\Http\Controllers\FixtureController;
use App\Modules\Training\Http\Controllers\PitchController;
use App\Modules\Training\Http\Controllers\ScheduleController;
use App\Modules\Training\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Schedule->value])->group(function (): void {
    Route::get(PageKey::Schedule->uri(), ScheduleController::class)->name(PageKey::Schedule->routeName());

    Route::get('/schedule/sessions/create', [SessionController::class, 'create'])->name('schedule.sessions.create');
    Route::post('/schedule/sessions', [SessionController::class, 'store'])->name('schedule.sessions.store');
    Route::get('/schedule/sessions/{trainingSession}/edit', [SessionController::class, 'edit'])->name('schedule.sessions.edit');
    Route::put('/schedule/sessions/{trainingSession}', [SessionController::class, 'update'])->name('schedule.sessions.update');
    Route::post('/schedule/sessions/{trainingSession}/cancel', [SessionController::class, 'cancel'])->name('schedule.sessions.cancel');
    Route::post('/schedule/sessions/bulk-cancel', BulkCancelSessionsController::class)->name('schedule.sessions.bulk-cancel');

    Route::get('/schedule/matches/create', [FixtureController::class, 'create'])->name('schedule.matches.create');
    Route::post('/schedule/matches', [FixtureController::class, 'store'])->name('schedule.matches.store');
    Route::get('/schedule/matches/{fixture}/edit', [FixtureController::class, 'edit'])->name('schedule.matches.edit');
    Route::put('/schedule/matches/{fixture}', [FixtureController::class, 'update'])->name('schedule.matches.update');
    Route::post('/schedule/matches/{fixture}/cancel', [FixtureController::class, 'cancel'])->name('schedule.matches.cancel');

    Route::get('/schedule/pitches/create', [PitchController::class, 'create'])->name('pitches.create');
    Route::post('/schedule/pitches', [PitchController::class, 'store'])->name('pitches.store');
    Route::get('/schedule/pitches/{pitch}/edit', [PitchController::class, 'edit'])->name('pitches.edit');
    Route::put('/schedule/pitches/{pitch}', [PitchController::class, 'update'])->name('pitches.update');
    Route::delete('/schedule/pitches/{pitch}', [PitchController::class, 'destroy'])->name('pitches.destroy');
});
