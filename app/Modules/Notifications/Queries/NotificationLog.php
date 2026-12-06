<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Queries;

use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Models\AppNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class NotificationLog
{
    public function paginate(?string $kind, ?string $status, ?string $search): LengthAwarePaginator
    {
        return AppNotification::query()
            ->with('creator:id,name')
            ->withCount([
                'recipients as read_count' => static fn (Builder $q): Builder => $q->whereNotNull('read_at'),
            ])
            ->when(
                in_array($kind, ['manual', 'automatic'], true),
                static fn (Builder $q): Builder => $q->where('kind', $kind),
            )
            ->when(
                $status !== null && NotificationStatus::tryFrom($status) !== null,
                static fn (Builder $q): Builder => $q->where('status', $status),
            )
            ->when(
                $search !== null && trim($search) !== '',
                static function (Builder $q) use ($search): void {
                    $term = '%'.trim($search).'%';
                    $q->where(static fn (Builder $sub) => $sub->where('title_ar', 'like', $term)->orWhere('title_en', 'like', $term));
                },
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }
}
