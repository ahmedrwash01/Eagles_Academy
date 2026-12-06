<?php

declare(strict_types=1);

namespace App\Modules\Trips\Database\Factories;

use App\Modules\Players\Models\Player;
use App\Modules\Trips\Enums\RegistrationSource;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripRegistration;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TripRegistration> */
final class TripRegistrationFactory extends Factory
{
    protected $model = TripRegistration::class;

    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'player_id' => Player::factory(),
            'amount' => '450.00',
            'source' => RegistrationSource::Manual,
            'status' => RegistrationStatus::Registered,
            'payment_id' => null,
            'registered_at' => now(),
            'cancelled_at' => null,
            'cancelled_by' => null,
        ];
    }
}
