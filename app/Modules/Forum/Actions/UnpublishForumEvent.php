<?php

declare(strict_types=1);

namespace App\Modules\Forum\Actions;

use App\Modules\Forum\Enums\EventStatus;
use App\Modules\Forum\Models\ForumEvent;

final class UnpublishForumEvent
{
    public function handle(ForumEvent $event): ForumEvent
    {
        $event->update(['status' => EventStatus::Draft]);

        return $event;
    }
}
