<?php

declare(strict_types=1);

namespace App\Modules\Trips\Tabs;

use App\Modules\Content\Contracts\ContentTab;

final class TripsTab implements ContentTab
{
    public function key(): string
    {
        return 'trips';
    }

    public function labelKey(): string
    {
        return 'trips::messages.tabs.trips';
    }

    public function order(): int
    {
        return 30;
    }

    public function routeName(): string
    {
        return 'content.trips.index';
    }

    public function badge(): ?int
    {
        return null;
    }
}
