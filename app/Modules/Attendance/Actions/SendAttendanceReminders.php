<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Actions;

use App\Modules\Attendance\Events\AttendanceRecordingOverdue;
use App\Modules\Attendance\Models\AttendanceReminder;
use App\Modules\Attendance\Queries\UnrecordedEntries;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class SendAttendanceReminders
{
    public function __construct(
        private readonly UnrecordedEntries $unrecorded,
        private readonly SettingsRepository $settings,
    ) {}

    public function execute(?CarbonInterface $now = null): int
    {
        $ref = CarbonImmutable::instance($now ?? now());
        $afterMinutes = max(0, $this->settings->int(SettingKey::AttendanceReminderAfterMinutes));
        $cutoff = $ref->subMinutes($afterMinutes);

        $entries = $this->unrecorded->endedBefore($cutoff, $ref);
        if ($entries->isEmpty()) {
            return 0;
        }

        $alreadyReminded = AttendanceReminder::query()
            ->get(['attendable_type', 'attendable_id'])
            ->map(static fn (AttendanceReminder $r): string => "{$r->attendable_type}-{$r->attendable_id}")
            ->flip();

        $sent = 0;
        foreach ($entries as $entry) {
            $key = "{$entry->source}-{$entry->id}";
            if ($alreadyReminded->has($key)) {
                continue;
            }

            AttendanceReminder::query()->create([
                'attendable_type' => $entry->source,
                'attendable_id' => $entry->id,
                'reminded_at' => $ref,
            ]);

            AttendanceRecordingOverdue::dispatch($entry->source, $entry->id, $entry->coachId);
            $sent++;
        }

        return $sent;
    }
}
