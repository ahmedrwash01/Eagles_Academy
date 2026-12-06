<?php

declare(strict_types=1);

namespace App\Modules\Forum\Actions;

use App\Modules\Forum\Models\ForumEvent;
use App\Modules\Shared\Services\ImageStorage;

final class DeleteForumEvent
{
    public function __construct(
        private readonly ImageStorage $images,
    ) {}

    public function handle(ForumEvent $event): void
    {
        $this->images->delete($event->cover_image_path);
        $event->delete();
    }
}
