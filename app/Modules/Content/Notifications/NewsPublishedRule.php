<?php

declare(strict_types=1);

namespace App\Modules\Content\Notifications;

use App\Modules\Content\Events\NewsPublished;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;

final class NewsPublishedRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'news_published';
    }

    public function group(): string
    {
        return 'operational';
    }

    public function order(): int
    {
        return 21;
    }

    public function type(): NotificationType
    {
        return NotificationType::News;
    }

    public function events(): array
    {
        return [NewsPublished::class];
    }

    public function placeholders(): array
    {
        return ['title'];
    }

    public function build(object $event): ?NotificationDraft
    {
        /** @var NewsPublished $event */
        $post = NewsPost::query()->find($event->postId);
        if ($post === null || ! $post->notify_on_publish) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('parents'),
            params: ['title' => $post->title],
            targetType: 'news',
            targetId: $post->id,
            dedupeKey: "news_published:{$post->id}",
        );
    }
}
