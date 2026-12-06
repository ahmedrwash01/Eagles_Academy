<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Queries;

use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Enums\ComplaintType;
use App\Modules\Complaints\Models\Complaint;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class ComplaintsList
{
    public function paginate(?string $status, ?string $type, ?int $categoryId, ?string $search): LengthAwarePaginator
    {
        return Complaint::query()
            ->with(['guardian', 'player', 'category', 'replier'])
            ->when(
                $status !== null && $status !== 'all' && ComplaintStatus::tryFrom($status) !== null,
                static fn (Builder $query): Builder => $query->where('status', $status),
            )
            ->when(
                $type !== null && ComplaintType::tryFrom($type) !== null,
                static fn (Builder $query): Builder => $query->where('type', $type),
            )
            ->when(
                $categoryId !== null && $categoryId > 0,
                static fn (Builder $query): Builder => $query->where('category_id', $categoryId),
            )
            ->when(
                $search !== null && trim($search) !== '',
                static function (Builder $query) use ($search): void {
                    $term = '%'.trim($search).'%';
                    $query->where(static function (Builder $sub) use ($term): void {
                        $sub->where('reference', 'like', $term)
                            ->orWhere('subject', 'like', $term)
                            ->orWhereHas('guardian', static function (Builder $guardian) use ($term): void {
                                $guardian->where('name', 'like', $term)
                                    ->orWhere('phone', 'like', $term);
                            });
                    });
                },
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function statusCounts(): array
    {
        $grouped = Complaint::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $newCount = (int) ($grouped[ComplaintStatus::New->value] ?? 0);
        $inProgressCount = (int) ($grouped[ComplaintStatus::InProgress->value] ?? 0);
        $resolvedCount = (int) ($grouped[ComplaintStatus::Resolved->value] ?? 0);

        return [
            ComplaintStatus::New->value => $newCount,
            ComplaintStatus::InProgress->value => $inProgressCount,
            ComplaintStatus::Resolved->value => $resolvedCount,
            'all' => $newCount + $inProgressCount + $resolvedCount,
        ];
    }
}
