<?php

declare(strict_types=1);

namespace App\Modules\Training\Notifications;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Training\Enums\ScheduleEntryKind;
use App\Modules\Training\Events\TrainingReminderDue;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;

final class TrainingReminderRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'training_reminder';
    }

    public function group(): string
    {
        return 'primary';
    }

    public function order(): int
    {
        return 3;
    }

    public function type(): NotificationType
    {
        return NotificationType::Training;
    }

    public function events(): array
    {
        return [TrainingReminderDue::class];
    }

    public function placeholders(): array
    {
        return ['team', 'date'];
    }

    public function defaultTarget(): array
    {
        return ['type' => 'app_screen', 'value' => 'schedule'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var TrainingReminderDue $event */
        if ($event->kind === ScheduleEntryKind::Match) {
            $fixture = Fixture::withoutBranchScope()->with('team:id,name_ar,name_en')->find($event->entryId);
            if ($fixture === null || $fixture->cancelled_at !== null) {
                return null;
            }

            return new NotificationDraft(
                audience: new AudienceSpec('team', ['team_id' => $fixture->team_id], $fixture->branch_id),
                params: ['team' => $fixture->team->name ?? '', 'date' => $fixture->kickoff_at->format('Y-m-d H:i')],
                targetType: 'app_screen',
                targetValue: 'schedule',
                dedupeKey: "training_reminder:fixture:{$fixture->id}",
            );
        }

        $session = TrainingSession::withoutBranchScope()->with(['team:id,name_ar,name_en', 'privateBooking'])->find($event->entryId);
        if ($session === null || $session->cancelled_at !== null) {
            return null;
        }

        $audience = $session->team_id !== null
            ? new AudienceSpec('team', ['team_id' => $session->team_id], $session->branch_id)
            : new AudienceSpec('players_list', ['player_ids' => array_filter([$session->privateBooking?->player_id])], $session->branch_id);

        return new NotificationDraft(
            audience: $audience,
            params: ['team' => $session->team->name ?? '', 'date' => $session->starts_at->format('Y-m-d H:i')],
            targetType: 'app_screen',
            targetValue: 'schedule',
            dedupeKey: "training_reminder:session:{$session->id}",
        );
    }
}
