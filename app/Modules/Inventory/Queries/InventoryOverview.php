<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Queries;

use App\Modules\Inventory\Models\InventoryProduct;
use App\Modules\Inventory\Services\StockAlerts;
use Illuminate\Support\Collection;

final readonly class InventoryOverview
{
    public function __construct(private StockAlerts $alerts) {}

    /**
     * @return Collection<int, array{product: InventoryProduct, levelsBySize: array<int, int>, total: int, alerts: list<array{type: string, size: ?int, message: string}>}>
     */
    public function fetch(): Collection
    {
        return InventoryProduct::query()
            ->with('stockLevels')
            ->orderBy('category')
            ->orderBy('id')
            ->get()
            ->map(function (InventoryProduct $product): array {
                $bySize = [];
                foreach ($product->stockLevels as $level) {
                    if ($level->size !== null) {
                        $bySize[$level->size] = $level->quantity;
                    }
                }

                return [
                    'product' => $product,
                    'levelsBySize' => $bySize,
                    'total' => (int) $product->stockLevels->sum('quantity'),
                    'alerts' => $this->alerts->forProduct($product),
                ];
            });
    }
}
