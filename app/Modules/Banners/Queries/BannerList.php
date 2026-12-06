<?php

declare(strict_types=1);

namespace App\Modules\Banners\Queries;

use App\Modules\Banners\Enums\BannerState;
use App\Modules\Banners\Models\Banner;
use App\Modules\Banners\Support\BannerStateResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class BannerList
{
    /** @return array{items: Collection<int, Banner>, counts: array<string, int>} */
    public function list(?string $stateFilter, ?int $branchId = null): array
    {
        $all = Banner::query()
            ->with('payment:id,status,method,amount')
            ->when(
                $branchId !== null,
                static fn (Builder $query): Builder => $query->where(static function (Builder $sub) use ($branchId): void {
                    $sub->whereNull('branch_id')->orWhere('branch_id', $branchId);
                }),
            )
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $counts = [
            'all' => $all->count(),
            BannerState::ShownNow->value => 0,
            BannerState::Scheduled->value => 0,
            BannerState::Stopped->value => 0,
            BannerState::Ended->value => 0,
        ];

        $filtered = $all->filter(static function (Banner $banner) use (&$counts, $stateFilter): bool {
            $state = BannerStateResolver::resolve($banner);
            $counts[$state->value]++;

            return $stateFilter === null || $stateFilter === 'all' || $state->value === $stateFilter;
        })->values();

        return ['items' => $filtered, 'counts' => $counts];
    }
}
