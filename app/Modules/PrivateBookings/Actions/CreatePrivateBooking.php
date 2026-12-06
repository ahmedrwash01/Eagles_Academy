<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Actions;

use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\DTOs\NewBooking;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Events\PrivateBookingRequested;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;

final class CreatePrivateBooking
{
    public function __construct(private readonly SettingsRepository $settings) {}

    public function execute(NewBooking $data): PrivateBooking
    {
        $player = Player::query()->findOrFail($data->playerId);
        $package = PrivatePackage::query()->findOrFail($data->packageId);
        $sessionMinutes = max(15, $this->settings->int(SettingKey::DefaultSessionMinutes));

        $booking = PrivateBooking::withoutBranchScope()->create([
            'branch_id' => $player->branch_id,
            'player_id' => $player->id,
            'package_id' => $package->id,
            'focus' => $data->focus,
            'source' => $data->source,
            'status' => BookingStatus::Pending,
            'location' => $package->location,
            'sessions_total' => $package->sessions_count,
            'amount' => $package->price,
            'session_minutes' => $sessionMinutes,
            'preferred_coach_id' => $data->preferredCoachId,
            'preferred_days' => $data->preferredDays,
            'preferred_after_time' => $data->preferredAfterTime,
            'preferred_notes' => $data->preferredNotes,
            'payment_id' => $data->paymentId,
        ]);

        PrivateBookingRequested::dispatch($booking->id);

        return $booking;
    }
}
