<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Enums\MovementReason;
use App\Modules\Inventory\Models\InventoryProduct;
use App\Modules\Inventory\Models\StockLevel;
use App\Modules\Inventory\Services\InventoryService;
use Illuminate\Database\Eloquent\Model;

final readonly class RestockStock
{
    public function __construct(private InventoryService $inventory) {}

    public function execute(InventoryProduct $product, ?int $size, int $quantity, MovementReason $reason = MovementReason::Return, ?Model $reference = null, ?int $userId = null): StockLevel
    {
        return $this->inventory->restock($product, $size, $quantity, $reason, $reference, $userId);
    }
}
