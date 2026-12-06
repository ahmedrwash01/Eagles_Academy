<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Providers;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Complaints\Queries\NewComplaintsSummary;
use App\Modules\Shared\Contracts\NavBadgeProvider;

final readonly class ComplaintsBadgeProvider implements NavBadgeProvider
{
    public function __construct(
        private NewComplaintsSummary $summary,
    ) {}

    public function counts(User $user): array
    {
        return [
            PageKey::Content->value => $this->summary->count(),
        ];
    }
}
