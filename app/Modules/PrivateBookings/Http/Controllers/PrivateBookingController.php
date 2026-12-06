<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Actions\CreateManualPrivateBooking;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Http\Requests\StorePrivateBookingRequest;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class PrivateBookingController
{
    public function create(): View
    {
        return view('private-bookings::create', [
            'players' => Player::query()->orderBy('name')->get(['id', 'name']),
            'packages' => PrivatePackage::query()->where('is_active', true)->orderBy('location')->orderBy('sessions_count')->get(),
            'coaches' => Coach::query()->where('is_on_leave', false)->orderBy('name')->get(['id', 'name', 'trains_goalkeepers']),
            'focuses' => BookingFocus::cases(),
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }

    public function store(
        StorePrivateBookingRequest $request,
        CreateManualPrivateBooking $action,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $booking = $action->execute($request->validated(), $user->id);

        return to_route('private-bookings.index', ['booking' => $booking->id])
            ->with('status', __('private-bookings::messages.flash.created'));
    }
}
