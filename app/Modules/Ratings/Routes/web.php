<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Ratings\Http\Controllers\CriterionController;
use App\Modules\Ratings\Http\Controllers\RatingController;
use App\Modules\Ratings\Http\Controllers\RatingReminderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Attendance->value])->group(function (): void {
    Route::get('/attendance/ratings/{player}/edit', [RatingController::class, 'edit'])->name('ratings.edit');
    Route::put('/attendance/ratings/{player}', [RatingController::class, 'update'])->name('ratings.update');
    Route::post('/attendance/ratings/{rating}/publish', [RatingController::class, 'publish'])->name('ratings.publish');
    Route::post('/attendance/ratings/publish-all', [RatingController::class, 'publishAll'])->name('ratings.publish-all');
    Route::post('/attendance/ratings/remind/{coach}', RatingReminderController::class)->name('ratings.remind');

    Route::post('/attendance/criteria', [CriterionController::class, 'store'])->name('criteria.store');
    Route::put('/attendance/criteria/{criterion}', [CriterionController::class, 'update'])->name('criteria.update');
    Route::post('/attendance/criteria/{criterion}/archive', [CriterionController::class, 'archive'])->name('criteria.archive');
});
