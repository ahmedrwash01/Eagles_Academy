<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Providers;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Attendance\Queries\UnrecordedEntries;
use App\Modules\Shared\Contracts\NavBadgeProvider;

final readonly class AttendanceBadgeProvider implements NavBadgeProvider
{
    public function __construct(private UnrecordedEntries $unrecorded) {}

    public function counts(User $user): array
    {
        return [
            PageKey::Attendance->value => $this->unrecorded->count(),
        ];
    }
}
