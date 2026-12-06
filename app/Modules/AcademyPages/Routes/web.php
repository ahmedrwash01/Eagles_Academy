<?php

declare(strict_types=1);

use App\Modules\AcademyPages\Http\Controllers\AcademyPagesController;
use App\Modules\AcademyPages\Http\Controllers\ItemController;
use App\Modules\AcademyPages\Http\Controllers\ItemOrderController;
use App\Modules\AcademyPages\Http\Controllers\SectionController;
use App\Modules\AcademyPages\Http\Controllers\SectionVisibilityController;
use App\Modules\Access\Enums\PageKey;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::AcademyPages->value])
    ->prefix('academy-pages')
    ->group(function (): void {
        Route::get('/', AcademyPagesController::class)->name('academy-pages.index');

        Route::put('/sections/{section}', [SectionController::class, 'update'])->name('academy.sections.update');
        Route::post('/sections/{section}/visibility', SectionVisibilityController::class)->name('academy.sections.visibility');

        Route::get('/sections/{section}/items/create', [ItemController::class, 'create'])->name('academy.items.create');
        Route::post('/sections/{section}/items', [ItemController::class, 'store'])->name('academy.items.store');
        Route::get('/sections/{section}/items/{item}/edit', [ItemController::class, 'edit'])->name('academy.items.edit');
        Route::put('/sections/{section}/items/{item}', [ItemController::class, 'update'])->name('academy.items.update');
        Route::delete('/sections/{section}/items/{item}', [ItemController::class, 'destroy'])->name('academy.items.destroy');
        Route::post('/sections/{section}/items/{item}/move', ItemOrderController::class)->name('academy.items.move');
    });
