<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Attendance\Http\Controllers\AttendanceController;
use App\Modules\Attendance\Http\Controllers\AttendanceExportController;
use App\Modules\Attendance\Http\Controllers\AttendancePageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Attendance->value])->group(function (): void {
    Route::get(PageKey::Attendance->uri(), AttendancePageController::class)->name(PageKey::Attendance->routeName());
    Route::post('/attendance/record', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::get('/attendance/export', AttendanceExportController::class)->name('attendance.export');
});
