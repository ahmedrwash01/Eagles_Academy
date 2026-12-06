<?php

declare(strict_types=1);

namespace App\Modules\Forum\Tabs;

use App\Modules\Content\Contracts\ContentTab;

final class ForumTab implements ContentTab
{
    public function key(): string
    {
        return 'forum';
    }

    public function labelKey(): string
    {
        return 'forum::messages.tabs.forum';
    }

    public function order(): int
    {
        return 40;
    }

    public function routeName(): string
    {
        return 'content.forum.index';
    }

    public function badge(): ?int
    {
        return null;
    }
}
