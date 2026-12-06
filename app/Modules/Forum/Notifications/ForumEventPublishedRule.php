<?php

declare(strict_types=1);

namespace App\Modules\Forum\Notifications;

use App\Modules\Forum\Events\ForumEventPublished;
use App\Modules\Forum\Models\ForumEvent;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;

final class ForumEventPublishedRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'forum_event_published';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 22;
    }

    public function type(): NotificationType
    {
        return NotificationType::General;
    }

    public function events(): array
    {
        return [ForumEventPublished::class];
    }

    public function placeholders(): array
    {
        return ['title', 'date'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var ForumEventPublished $event */
        $forumEvent = ForumEvent::withoutBranchScope()->find($event->eventId);
        if ($forumEvent === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('parents', [], $forumEvent->branch_id),
            params: ['title' => $forumEvent->title, 'date' => $forumEvent->starts_at->format('Y-m-d H:i')],
            targetType: 'event',
            targetId: $forumEvent->id,
            dedupeKey: "forum_event:{$forumEvent->id}",
        );
    }
}
