<?php

declare(strict_types=1);

use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

Route::name('public.')->group(function (): void {
    Route::get('/', [PublicSiteController::class, 'home'])->name('home');
    Route::get('/about', [PublicSiteController::class, 'about'])->name('about');
    Route::get('/programs', [PublicSiteController::class, 'programs'])->name('programs');
    Route::get('/news', [PublicSiteController::class, 'news'])->name('news');
    Route::get('/register', [PublicSiteController::class, 'register'])->name('register');
    Route::post('/register', [PublicSiteController::class, 'storeRegistration'])->name('register.store');
    Route::get('/policies/{key}', [PublicSiteController::class, 'policy'])->name('policy');
});
