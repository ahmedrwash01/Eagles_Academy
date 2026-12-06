<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Widgets;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Dashboard\Contracts\DashboardWidget;
use App\Modules\Dashboard\Enums\WidgetSlot;
use App\Modules\Training\Queries\NextFixture;

final readonly class NextFixtureWidget implements DashboardWidget
{
    public function __construct(
        private NextFixture $nextFixture,
    ) {}

    public function key(): string
    {
        return 'next-fixture';
    }

    public function page(): PageKey
    {
        return PageKey::Lineup;
    }

    public function slot(): WidgetSlot
    {
        return WidgetSlot::Alerts;
    }

    public function order(): int
    {
        return 20;
    }

    public function view(): string
    {
        return 'dashboard::widgets.next-fixture';
    }

    public function data(): array
    {
        return [
            'fixture' => $this->nextFixture->upcoming(),
        ];
    }
}
