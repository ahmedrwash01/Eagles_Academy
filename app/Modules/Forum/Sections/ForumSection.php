<?php

declare(strict_types=1);

namespace App\Modules\Forum\Sections;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\DTOs\ItemSchema;
use App\Modules\Forum\Enums\EventStatus;
use App\Modules\Forum\Models\ForumEvent;

final class ForumSection implements AcademySectionDefinition
{
    public function key(): string
    {
        return 'forum';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 80;
    }

    public function type(): string
    {
        return 'derived';
    }

    public function icon(): string
    {
        return 'calendar-heart';
    }

    public function supportsCta(): bool
    {
        return false;
    }

    public function canHide(): bool
    {
        return true;
    }

    public function itemSchema(): ?ItemSchema
    {
        return null;
    }

    public function count(): int
    {
        return ForumEvent::query()
            ->where('status', EventStatus::Published->value)
            ->where('starts_at', '>=', now())
            ->count();
    }

    public function manageRoute(): string
    {
        return 'content.forum.index';
    }
}
