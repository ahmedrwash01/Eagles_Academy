<?php

declare(strict_types=1);

use App\Modules\Shared\Http\Controllers\DesignSystemController;
use App\Modules\Shared\Http\Controllers\HealthController;
use App\Modules\Shared\Http\Controllers\SwitchLocaleController;
use Illuminate\Support\Facades\Route;

Route::post('/locale', SwitchLocaleController::class)->name('shared.locale.switch');
Route::get('/design-system', DesignSystemController::class)->name('shared.design-system');
Route::get('/health', HealthController::class)->name('app.health');
