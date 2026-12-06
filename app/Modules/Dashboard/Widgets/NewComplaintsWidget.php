<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Widgets;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Complaints\Queries\NewComplaintsSummary;
use App\Modules\Dashboard\Contracts\DashboardWidget;
use App\Modules\Dashboard\Enums\WidgetSlot;
use App\Modules\Shared\Support\Locale;

final readonly class NewComplaintsWidget implements DashboardWidget
{
    public function __construct(
        private NewComplaintsSummary $complaints,
    ) {}

    public function key(): string
    {
        return 'new-complaints';
    }

    public function page(): PageKey
    {
        return PageKey::Content;
    }

    public function slot(): WidgetSlot
    {
        return WidgetSlot::Alerts;
    }

    public function order(): int
    {
        return 30;
    }

    public function view(): string
    {
        return 'dashboard::widgets.new-complaints';
    }

    public function data(): array
    {
        $latest = $this->complaints->latestCreatedAt();

        return [
            'count' => $this->complaints->count(),
            'latestAgo' => $latest?->locale(Locale::current())->diffForHumans(),
        ];
    }
}
