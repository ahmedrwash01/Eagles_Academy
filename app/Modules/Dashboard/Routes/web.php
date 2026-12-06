<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Dashboard\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get(PageKey::Home->uri(), HomeController::class)
        ->middleware('page:'.PageKey::Home->value)
        ->name(PageKey::Home->routeName());
});
