<?php

declare(strict_types=1);

namespace App\Modules\Forum\Queries;

use App\Modules\Forum\Enums\EventStatus;
use App\Modules\Forum\Models\ForumEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class ForumEventList
{
    public function paginate(?string $filter, ?string $search): LengthAwarePaginator
    {
        $query = ForumEvent::query()
            ->when(
                $search !== null && trim($search) !== '',
                static function (Builder $q) use ($search): void {
                    $term = '%'.trim($search).'%';
                    $q->where(static function (Builder $sub) use ($term): void {
                        $sub->where('title_ar', 'like', $term)
                            ->orWhere('title_en', 'like', $term)
                            ->orWhere('location_ar', 'like', $term);
                    });
                },
            );

        $now = now();

        match ($filter) {
            'past' => $query->where('status', EventStatus::Published->value)->where('starts_at', '<', $now),
            'draft' => $query->where('status', EventStatus::Draft->value),
            'cancelled' => $query->where('status', EventStatus::Cancelled->value),
            default => $query->where('status', EventStatus::Published->value)->where('starts_at', '>=', $now),
        };

        return $query->orderBy('starts_at')->orderByDesc('id')->paginate(10)->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $now = now();

        return [
            'upcoming' => ForumEvent::query()->where('status', EventStatus::Published->value)->where('starts_at', '>=', $now)->count(),
            'past' => ForumEvent::query()->where('status', EventStatus::Published->value)->where('starts_at', '<', $now)->count(),
            'draft' => ForumEvent::query()->where('status', EventStatus::Draft->value)->count(),
            'cancelled' => ForumEvent::query()->where('status', EventStatus::Cancelled->value)->count(),
        ];
    }
}
