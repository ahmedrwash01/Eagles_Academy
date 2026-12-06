<?php

declare(strict_types=1);

namespace App\Modules\Content\Queries;

use App\Modules\Content\Enums\NewsCategory;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class NewsList
{
    public function paginate(?string $status, ?string $category, ?string $search, ?int $branchId = null): LengthAwarePaginator
    {
        return NewsPost::query()
            ->with('author')
            ->when(
                $branchId !== null,
                static fn (Builder $query): Builder => $query->where(static function (Builder $sub) use ($branchId): void {
                    $sub->whereNull('branch_id')->orWhere('branch_id', $branchId);
                }),
            )
            ->when(
                $status !== null && NewsStatus::tryFrom($status) !== null,
                static fn (Builder $query): Builder => $query->where('status', $status),
            )
            ->when(
                $category !== null && NewsCategory::tryFrom($category) !== null,
                static fn (Builder $query): Builder => $query->where('category', $category),
            )
            ->when(
                $search !== null && trim($search) !== '',
                static function (Builder $query) use ($search): void {
                    $term = '%'.trim($search).'%';
                    $query->where(static function (Builder $sub) use ($term): void {
                        $sub->where('title_ar', 'like', $term)
                            ->orWhere('title_en', 'like', $term);
                    });
                },
            )
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function statusCounts(?int $branchId = null): array
    {
        $grouped = NewsPost::query()
            ->when(
                $branchId !== null,
                static fn (Builder $query): Builder => $query->where(static function (Builder $sub) use ($branchId): void {
                    $sub->whereNull('branch_id')->orWhere('branch_id', $branchId);
                }),
            )
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = [
            'all' => 0,
            NewsStatus::Published->value => (int) ($grouped[NewsStatus::Published->value] ?? 0),
            NewsStatus::Scheduled->value => (int) ($grouped[NewsStatus::Scheduled->value] ?? 0),
            NewsStatus::Draft->value => (int) ($grouped[NewsStatus::Draft->value] ?? 0),
        ];

        $counts['all'] = $counts[NewsStatus::Published->value]
            + $counts[NewsStatus::Scheduled->value]
            + $counts[NewsStatus::Draft->value];

        return $counts;
    }
}
