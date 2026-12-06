<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Enums\MovementReason;
use App\Modules\Inventory\Exceptions\InsufficientStock;
use App\Modules\Inventory\Models\InventoryProduct;
use App\Modules\Inventory\Models\StockLevel;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class InventoryService
{
    public function issue(
        InventoryProduct $product,
        ?int $size,
        int $quantity,
        MovementReason $reason,
        ?Model $reference = null,
        ?int $userId = null,
    ): StockLevel {
        if ($quantity <= 0) {
            throw InsufficientStock::forProduct($product->name, $size);
        }
        if ($product->has_sizes && $size === null) {
            throw InsufficientStock::sizeRequired($product->name);
        }

        $targetSize = $product->has_sizes ? $size : null;

        return DB::transaction(function () use ($product, $targetSize, $quantity, $reason, $reference, $userId): StockLevel {
            $level = StockLevel::query()
                ->where('product_id', $product->id)
                ->when($targetSize === null, static fn ($q) => $q->whereNull('size'), static fn ($q) => $q->where('size', $targetSize))
                ->lockForUpdate()
                ->first();

            if ($level === null || $level->quantity < $quantity) {
                throw InsufficientStock::forProduct($product->name, $targetSize);
            }

            $level->forceFill(['quantity' => $level->quantity - $quantity])->save();

            StockMovement::query()->create([
                'product_id' => $product->id,
                'size' => $targetSize,
                'quantity' => -$quantity,
                'reason' => $reason,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'created_by' => $userId,
                'created_at' => now(),
            ]);

            return $level->refresh();
        });
    }

    public function restock(
        InventoryProduct $product,
        ?int $size,
        int $quantity,
        MovementReason $reason,
        ?Model $reference = null,
        ?int $userId = null,
    ): StockLevel {
        $targetSize = $product->has_sizes ? $size : null;

        return DB::transaction(function () use ($product, $targetSize, $quantity, $reason, $reference, $userId): StockLevel {
            $level = StockLevel::query()
                ->where('product_id', $product->id)
                ->when($targetSize === null, static fn ($q) => $q->whereNull('size'), static fn ($q) => $q->where('size', $targetSize))
                ->lockForUpdate()
                ->first();

            if ($level === null) {
                $level = StockLevel::query()->create([
                    'product_id' => $product->id,
                    'size' => $targetSize,
                    'quantity' => $quantity,
                ]);
            } else {
                $level->forceFill(['quantity' => $level->quantity + $quantity])->save();
            }

            StockMovement::query()->create([
                'product_id' => $product->id,
                'size' => $targetSize,
                'quantity' => $quantity,
                'reason' => $reason,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'created_by' => $userId,
                'created_at' => now(),
            ]);

            return $level->refresh();
        });
    }
}
