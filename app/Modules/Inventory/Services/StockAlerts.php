<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Models\InventoryProduct;

final class StockAlerts
{
    /**
     * @return list<array{type: string, size: ?int, message: string}>
     */
    public function forProduct(InventoryProduct $product): array
    {
        $product->loadMissing('stockLevels');
        $alerts = [];

        if ($product->has_sizes) {
            foreach ($product->stockLevels->sortBy('size') as $level) {
                if ($level->quantity === 0) {
                    $alerts[] = [
                        'type' => 'sold_out',
                        'size' => $level->size,
                        'message' => __('inventory::messages.alerts.size_sold_out', ['size' => $level->size]),
                    ];
                } elseif ($level->quantity <= $product->low_stock_threshold) {
                    $alerts[] = [
                        'type' => 'low',
                        'size' => $level->size,
                        'message' => __('inventory::messages.alerts.size_low', ['size' => $level->size]),
                    ];
                }
            }

            return $alerts;
        }

        $total = (int) $product->stockLevels->sum('quantity');
        if ($total === 0) {
            $alerts[] = ['type' => 'sold_out', 'size' => null, 'message' => __('inventory::messages.alerts.sold_out')];
        } elseif ($total <= $product->low_stock_threshold) {
            $alerts[] = ['type' => 'low', 'size' => null, 'message' => __('inventory::messages.alerts.low')];
        }

        return $alerts;
    }
}
