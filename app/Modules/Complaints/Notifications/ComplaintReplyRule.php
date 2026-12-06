<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Notifications;

use App\Modules\Complaints\Events\ComplaintReplied;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Players\Models\Player;

final class ComplaintReplyRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'complaint_reply';
    }

    public function group(): string
    {
        return 'primary';
    }

    public function order(): int
    {
        return 10;
    }

    public function type(): NotificationType
    {
        return NotificationType::Complaint;
    }

    public function events(): array
    {
        return [ComplaintReplied::class];
    }

    public function placeholders(): array
    {
        return ['reference'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var ComplaintReplied $event */
        if ($event->guardianId === null) {
            return null;
        }
        $complaint = Complaint::withoutBranchScope()->find($event->complaintId);
        $playerIds = Player::withoutBranchScope()->where('guardian_id', $event->guardianId)->pluck('id')->all();
        if ($playerIds === []) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => $playerIds], $complaint?->branch_id),
            params: ['reference' => $event->reference],
            targetType: 'complaint',
            targetId: $event->complaintId,
            dedupeKey: "complaint_reply:{$event->replyId}",
        );
    }
}
