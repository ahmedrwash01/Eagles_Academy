<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Enums\ProductCategory;
use App\Modules\Inventory\Models\InventoryProduct;
use App\Modules\Players\Enums\KitItem;

final class UpdateProduct
{
    public function execute(
        InventoryProduct $product,
        string $nameAr,
        string $nameEn,
        ProductCategory $category,
        string $price,
        bool $hasSizes,
        ?KitItem $kitItem,
        int $lowStockThreshold,
        bool $isActive,
    ): InventoryProduct {
        $product->forceFill([
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'category' => $category,
            'price' => $price,
            'has_sizes' => $hasSizes,
            'kit_item' => $kitItem,
            'low_stock_threshold' => $lowStockThreshold,
            'is_active' => $isActive,
        ])->save();

        return $product->refresh();
    }
}
