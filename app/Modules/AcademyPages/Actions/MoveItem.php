<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Actions;

use App\Modules\AcademyPages\Models\AcademyItem;
use Illuminate\Support\Facades\DB;

final class MoveItem
{
    public function handle(AcademyItem $item, string $direction): void
    {
        DB::transaction(function () use ($item, $direction): void {
            $items = AcademyItem::query()
                ->where('section_id', $item->section_id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->values();

            $index = $items->search(static fn (AcademyItem $row): bool => $row->id === $item->id);
            if ($index === false) {
                return;
            }

            $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if (! isset($items[$swapIndex])) {
                return;
            }

            /** @var AcademyItem $current */
            $current = $items[$index];
            /** @var AcademyItem $neighbour */
            $neighbour = $items[$swapIndex];

            $temp = $current->sort_order;
            $current->update(['sort_order' => $neighbour->sort_order]);
            $neighbour->update(['sort_order' => $temp === $neighbour->sort_order ? $temp + ($direction === 'up' ? 1 : -1) : $temp]);
        });
    }
}
