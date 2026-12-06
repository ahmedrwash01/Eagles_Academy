<?php

declare(strict_types=1);

namespace App\Modules\Trips\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Trip> */
final class TripFactory extends Factory
{
    protected $model = Trip::class;

    public function definition(): array
    {
        $startsOn = now()->addDays(14)->startOfDay();

        return [
            'branch_id' => Branch::factory(),
            'title_ar' => 'رحلة '.$this->faker->unique()->numberBetween(1, 9999),
            'title_en' => null,
            'description_ar' => $this->faker->paragraph(),
            'description_en' => null,
            'program_ar' => 'برنامج الرحلة الكامل',
            'program_en' => null,
            'includes_ar' => 'الانتقالات والوجبات',
            'includes_en' => null,
            'destination' => 'العين السخنة',
            'meeting_point' => 'بوابة النادي الرئيسية',
            'starts_on' => $startsOn,
            'ends_on' => $startsOn->copy()->addDay(),
            'price' => '450.00',
            'seats_total' => 40,
            'registration_opens_at' => now()->subDay(),
            'payment_due_on' => $startsOn->copy()->subDays(3),
            'cover_image_path' => null,
            'status' => TripStatus::Published,
            'notify_on_publish' => false,
            'registration_notified_at' => null,
            'created_by' => User::factory(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => TripStatus::Draft]);
    }
}
