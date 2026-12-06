<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Tabs;

use App\Modules\Complaints\Queries\NewComplaintsSummary;
use App\Modules\Content\Contracts\ContentTab;

final class ComplaintsTab implements ContentTab
{
    public function __construct(
        private readonly NewComplaintsSummary $summary,
    ) {}

    public function key(): string
    {
        return 'complaints';
    }

    public function labelKey(): string
    {
        return 'complaints::messages.tabs.complaints';
    }

    public function order(): int
    {
        return 50;
    }

    public function routeName(): string
    {
        return 'content.complaints.index';
    }

    public function badge(): ?int
    {
        $count = $this->summary->count();

        return $count > 0 ? $count : null;
    }
}
