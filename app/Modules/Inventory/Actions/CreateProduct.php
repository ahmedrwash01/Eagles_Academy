<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Inventory\Enums\MovementReason;
use App\Modules\Inventory\Enums\ProductCategory;
use App\Modules\Inventory\Models\InventoryProduct;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Players\Enums\KitItem;
use Illuminate\Support\Facades\DB;

final readonly class CreateProduct
{
    public function __construct(
        private CurrentBranch $currentBranch,
        private InventoryService $inventory,
    ) {}

    /**
     * @param  array<int, int>  $quantitiesBySize
     */
    public function execute(
        string $nameAr,
        string $nameEn,
        ProductCategory $category,
        string $price,
        bool $hasSizes,
        ?KitItem $kitItem,
        int $lowStockThreshold,
        bool $isActive,
        array $quantitiesBySize = [],
        int $flatQuantity = 0,
        ?int $userId = null,
    ): InventoryProduct {
        return DB::transaction(function () use ($nameAr, $nameEn, $category, $price, $hasSizes, $kitItem, $lowStockThreshold, $isActive, $quantitiesBySize, $flatQuantity, $userId): InventoryProduct {
            $product = InventoryProduct::query()->create([
                'branch_id' => $this->currentBranch->id(),
                'name_ar' => $nameAr,
                'name_en' => $nameEn,
                'category' => $category,
                'price' => $price,
                'has_sizes' => $hasSizes,
                'kit_item' => $kitItem,
                'low_stock_threshold' => $lowStockThreshold,
                'is_active' => $isActive,
            ]);

            if ($hasSizes) {
                foreach ($quantitiesBySize as $size => $qty) {
                    $this->inventory->restock($product, (int) $size, max(0, (int) $qty), MovementReason::Restock, $product, $userId);
                }
            } else {
                $this->inventory->restock($product, null, max(0, $flatQuantity), MovementReason::Restock, $product, $userId);
            }

            return $product->refresh();
        });
    }
}
