<?php

declare(strict_types=1);

namespace App\Modules\Activity\Queries;

use App\Modules\Access\Models\User;
use App\Modules\Activity\Models\ActivityEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class UserActivity
{
    /** @return LengthAwarePaginator<int, ActivityEntry> */
    public function execute(User $user, int $perPage = 25): LengthAwarePaginator
    {
        return ActivityEntry::query()
            ->where('user_id', $user->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
