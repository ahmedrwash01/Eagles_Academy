<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Complaints\Http\Controllers\ComplaintCategoryController;
use App\Modules\Complaints\Http\Controllers\ComplaintController;
use App\Modules\Complaints\Http\Controllers\GuardianSearchController;
use App\Modules\Content\Http\Controllers\ContentController;
use App\Modules\Content\Http\Controllers\NewsController;
use App\Modules\Content\Http\Controllers\NewsPublicationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Content->value])
    ->prefix('content')
    ->name('content.')
    ->group(function (): void {
        Route::get('/', ContentController::class)->name('index');

        Route::get('/news', [NewsController::class, 'index'])->name('news.index');
        Route::post('/news', [NewsController::class, 'store'])->name('news.store');
        Route::put('/news/{post}', [NewsController::class, 'update'])->name('news.update');
        Route::post('/news/{post}/unpublish', [NewsPublicationController::class, 'unpublish'])->name('news.unpublish');
        Route::delete('/news/{post}', [NewsController::class, 'destroy'])->name('news.destroy');

        Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');
        Route::post('/complaints/{complaint}/reply', [ComplaintController::class, 'reply'])->name('complaints.reply');
        Route::patch('/complaints/{complaint}/status', [ComplaintController::class, 'status'])->name('complaints.status');

        Route::post('/complaint-categories', [ComplaintCategoryController::class, 'store'])->name('complaint-categories.store');
        Route::put('/complaint-categories/{category}', [ComplaintCategoryController::class, 'update'])->name('complaint-categories.update');
        Route::post('/complaint-categories/{category}/archive', [ComplaintCategoryController::class, 'archive'])->name('complaint-categories.archive');

        Route::get('/guardians/search', GuardianSearchController::class)->name('guardians.search');
    });
