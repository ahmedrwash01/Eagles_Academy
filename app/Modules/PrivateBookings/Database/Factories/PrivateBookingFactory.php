<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingSource;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PrivateBooking> */
final class PrivateBookingFactory extends Factory
{
    protected $model = PrivateBooking::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'player_id' => Player::factory(),
            'package_id' => PrivatePackage::factory(),
            'focus' => BookingFocus::General,
            'source' => BookingSource::App,
            'status' => BookingStatus::Pending,
            'location' => PrivateLocation::InPitch,
            'sessions_total' => 4,
            'amount' => '1100.00',
            'session_minutes' => 90,
            'preferred_coach_id' => null,
            'preferred_days' => [0, 2],
            'preferred_after_time' => '18:00:00',
            'preferred_notes' => null,
            'payment_id' => null,
            'coach_id' => null,
            'confirmed_at' => null,
            'confirmed_by' => null,
            'cancelled_at' => null,
            'cancelled_by' => null,
            'cancellation_reason' => null,
        ];
    }
}
