<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Shared\Enums\RecordedVia;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AttendanceSheet> */
final class AttendanceSheetFactory extends Factory
{
    protected $model = AttendanceSheet::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'attendable_type' => 'session',
            'attendable_id' => TrainingSession::factory(),
            'recorded_by' => User::factory(),
            'recorded_via' => RecordedVia::Dashboard,
            'recorded_at' => now(),
            'edited_by' => null,
            'edited_at' => null,
            'version' => 1,
        ];
    }
}
