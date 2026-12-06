<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Notifications;

use App\Modules\Attendance\Events\AttendanceRecordingOverdue;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;

final class AttendanceOverdueRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'attendance_overdue';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 24;
    }

    public function type(): NotificationType
    {
        return NotificationType::Attendance;
    }

    public function events(): array
    {
        return [AttendanceRecordingOverdue::class];
    }

    public function placeholders(): array
    {
        return ['coach'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var AttendanceRecordingOverdue $event */
        $coach = $event->coachId !== null ? Coach::withoutBranchScope()->find($event->coachId) : null;
        if ($coach === null || $coach->user_id === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('user_ids', ['user_ids' => [$coach->user_id]], $coach->branch_id),
            params: ['coach' => $coach->name],
            dedupeKey: "attendance_overdue:{$event->attendableType}:{$event->attendableId}",
        );
    }
}
