<?php

declare(strict_types=1);

namespace App\Modules\Content\Tabs;

use App\Modules\Content\Contracts\ContentTab;

final class NewsTab implements ContentTab
{
    public function key(): string
    {
        return 'news';
    }

    public function labelKey(): string
    {
        return 'content::messages.tabs.news';
    }

    public function order(): int
    {
        return 10;
    }

    public function routeName(): string
    {
        return 'content.news.index';
    }

    public function badge(): ?int
    {
        return null;
    }
}
