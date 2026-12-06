<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Tabs;

use App\Modules\Content\Contracts\ContentTab;

final class TournamentsTab implements ContentTab
{
    public function key(): string
    {
        return 'tournaments';
    }

    public function labelKey(): string
    {
        return 'tournaments::messages.tabs.tournaments';
    }

    public function order(): int
    {
        return 20;
    }

    public function routeName(): string
    {
        return 'content.tournaments.index';
    }

    public function badge(): ?int
    {
        return null;
    }
}
