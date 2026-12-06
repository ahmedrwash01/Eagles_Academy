<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Database\Factories;

use App\Modules\Attendance\Models\AttendanceReminder;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AttendanceReminder> */
final class AttendanceReminderFactory extends Factory
{
    protected $model = AttendanceReminder::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'attendable_type' => 'session',
            'attendable_id' => TrainingSession::factory(),
            'reminded_at' => now(),
        ];
    }
}
