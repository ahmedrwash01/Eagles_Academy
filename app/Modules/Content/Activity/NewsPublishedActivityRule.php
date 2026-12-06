<?php

declare(strict_types=1);

namespace App\Modules\Content\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Content\Events\NewsPublished;

final class NewsPublishedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return NewsPublished::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof NewsPublished) {
            return null;
        }

        return new ActivityDraft(
            action: 'content.news_published',
            subjectType: 'news_post',
            subjectId: $event->postId,
            params: [
                'id' => $event->postId,
                'category' => $event->category,
            ],
            linkRoute: 'content.index',
        );
    }
}
