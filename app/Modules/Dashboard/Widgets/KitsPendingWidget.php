<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Widgets;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Dashboard\Contracts\DashboardWidget;
use App\Modules\Dashboard\Enums\WidgetSlot;
use App\Modules\Players\Queries\PlayerSummary;

final readonly class KitsPendingWidget implements DashboardWidget
{
    public function __construct(
        private PlayerSummary $players,
    ) {}

    public function key(): string
    {
        return 'kits-pending';
    }

    public function page(): PageKey
    {
        return PageKey::Players;
    }

    public function slot(): WidgetSlot
    {
        return WidgetSlot::Alerts;
    }

    public function order(): int
    {
        return 10;
    }

    public function view(): string
    {
        return 'dashboard::widgets.kits-pending';
    }

    public function data(): array
    {
        $summary = $this->players->kitsPendingSummary();

        return [
            'count' => $summary['count'],
            'sizesText' => implode(', ', $summary['sizes']),
        ];
    }
}
