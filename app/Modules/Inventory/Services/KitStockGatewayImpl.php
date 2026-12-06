<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Enums\MovementReason;
use App\Modules\Inventory\Exceptions\InsufficientStock;
use App\Modules\Inventory\Models\InventoryProduct;
use App\Modules\Players\Contracts\KitStockGateway;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Models\Player;

final readonly class KitStockGatewayImpl implements KitStockGateway
{
    public function __construct(private InventoryService $inventory) {}

    public function issue(Player $player, KitItem $item, ?int $userId = null): void
    {
        $product = InventoryProduct::withoutBranchScope()
            ->where('branch_id', $player->branch_id)
            ->where('kit_item', $item)
            ->first();

        if ($product === null) {
            return;
        }

        if ($product->has_sizes && $player->kit_size === null) {
            throw InsufficientStock::sizeRequired($product->name);
        }

        $this->inventory->issue($product, $player->kit_size, 1, MovementReason::Delivery, $player, $userId);
    }

    public function restock(Player $player, KitItem $item, ?int $userId = null): void
    {
        $product = InventoryProduct::withoutBranchScope()
            ->where('branch_id', $player->branch_id)
            ->where('kit_item', $item)
            ->first();

        if ($product === null) {
            return;
        }

        if ($product->has_sizes && $player->kit_size === null) {
            return;
        }

        $this->inventory->restock($product, $player->kit_size, 1, MovementReason::DeliveryUndo, $player, $userId);
    }
}
