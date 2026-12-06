<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\PrivateBookings\Http\Controllers\BookingCancellationController;
use App\Modules\PrivateBookings\Http\Controllers\BookingCoachController;
use App\Modules\PrivateBookings\Http\Controllers\BookingConfirmationController;
use App\Modules\PrivateBookings\Http\Controllers\PrivateBookingController;
use App\Modules\PrivateBookings\Http\Controllers\PrivateBookingsPageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::PrivateBookings->value])
    ->prefix(PageKey::PrivateBookings->uri())
    ->group(function (): void {
        Route::get('/', PrivateBookingsPageController::class)->name('private-bookings.index');
        Route::get('/create', [PrivateBookingController::class, 'create'])->name('private-bookings.create');
        Route::post('/', [PrivateBookingController::class, 'store'])->name('private-bookings.store');
        Route::post('/{booking}/confirm', BookingConfirmationController::class)->name('private-bookings.confirm');
        Route::get('/{booking}/coach', [BookingCoachController::class, 'edit'])->name('private-bookings.coach.edit');
        Route::put('/{booking}/coach', [BookingCoachController::class, 'update'])->name('private-bookings.coach.update');
        Route::post('/{booking}/cancel', BookingCancellationController::class)->name('private-bookings.cancel');
    });
