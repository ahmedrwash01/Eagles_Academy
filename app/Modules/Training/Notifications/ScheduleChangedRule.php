<?php

declare(strict_types=1);

namespace App\Modules\Training\Notifications;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Training\Enums\ScheduleEntryKind;
use App\Modules\Training\Events\ScheduleEntryCancelled;
use App\Modules\Training\Events\ScheduleEntryRescheduled;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;

final class ScheduleChangedRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'schedule_changed';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 17;
    }

    public function type(): NotificationType
    {
        return NotificationType::Schedule;
    }

    public function events(): array
    {
        return [ScheduleEntryRescheduled::class, ScheduleEntryCancelled::class];
    }

    public function placeholders(): array
    {
        return ['team', 'date'];
    }

    public function bodyKey(object $event): string
    {
        return $event instanceof ScheduleEntryCancelled
            ? 'notifications::rules.schedule_changed.body_cancelled'
            : 'notifications::rules.schedule_changed.body_rescheduled';
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var ScheduleEntryRescheduled|ScheduleEntryCancelled $event */
        if ($event->kind === ScheduleEntryKind::Match) {
            $fixture = Fixture::withoutBranchScope()->with('team:id,name_ar,name_en')->find($event->entryId);
            if ($fixture === null) {
                return null;
            }

            return new NotificationDraft(
                audience: new AudienceSpec('team', ['team_id' => $fixture->team_id], $fixture->branch_id),
                params: ['team' => $fixture->team->name ?? '', 'date' => $fixture->kickoff_at->format('Y-m-d H:i')],
                targetType: 'app_screen',
                targetValue: 'schedule',
            );
        }

        $session = TrainingSession::withoutBranchScope()->with(['team:id,name_ar,name_en', 'privateBooking'])->find($event->entryId);
        if ($session === null) {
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
        );
    }
}
