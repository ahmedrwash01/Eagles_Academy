<?php

declare(strict_types=1);

namespace App\Modules\Banners\Actions;

use App\Modules\Banners\Models\Banner;
use Illuminate\Support\Facades\DB;

final class MoveBanner
{
    public function handle(Banner $banner, string $direction): void
    {
        DB::transaction(function () use ($banner, $direction): void {
            $items = Banner::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->values();

            $index = $items->search(static fn (Banner $row): bool => $row->id === $banner->id);
            if ($index === false) {
                return;
            }

            $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if (! isset($items[$swapIndex])) {
                return;
            }

            /** @var Banner $current */
            $current = $items[$index];
            /** @var Banner $neighbour */
            $neighbour = $items[$swapIndex];

            $temp = $current->sort_order;
            $current->update(['sort_order' => $neighbour->sort_order]);
            $neighbour->update(['sort_order' => $temp === $neighbour->sort_order ? $temp + ($direction === 'up' ? 1 : -1) : $temp]);
        });
    }
}
