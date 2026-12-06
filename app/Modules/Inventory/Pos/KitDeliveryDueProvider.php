<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Pos;

use App\Modules\Inventory\Models\InventoryProduct;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Contracts\PlayerDueProvider;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DueItem;
use App\Modules\Pos\Enums\SaleKind;

final class KitDeliveryDueProvider implements PlayerDueProvider
{
    public function dues(Player $player): array
    {
        $deliveries = KitDelivery::query()
            ->where('player_id', $player->id)
            ->whereNull('delivered_at')
            ->get();

        if ($deliveries->isEmpty()) {
            return [];
        }

        $products = InventoryProduct::withoutBranchScope()
            ->where('branch_id', $player->branch_id)
            ->whereNotNull('kit_item')
            ->get()
            ->keyBy(static fn (InventoryProduct $p): string => (string) $p->kit_item?->value);

        $items = [];
        foreach ($deliveries as $delivery) {
            $product = $products->get($delivery->item->value);
            $deliveryOnly = $delivery->item !== KitItem::Jacket;
            $items[] = new DueItem(
                title: $product !== null ? $product->name : __("players::messages.kit_items.{$delivery->item->value}"),
                subtitle: $player->kit_size ? __('pos::messages.dues.size', ['size' => $player->kit_size]) : __('pos::messages.dues.no_size'),
                amount: $deliveryOnly ? '0.00' : ($product !== null ? (string) $product->price : '0.00'),
                badge: $deliveryOnly ? __('pos::messages.dues.delivery_only') : __('pos::messages.dues.record_delivery'),
                badgeVariant: $deliveryOnly ? 'info' : 'neutral',
                action: $deliveryOnly ? 'record_delivery' : 'add_to_invoice',
                cartLine: (! $deliveryOnly && $product !== null)
                    ? new CartLine(SaleKind::Merchandise, $product->id, $player->kit_size, 1)
                    : null,
                kitDeliveryId: $delivery->id,
                deliveryOnly: $deliveryOnly,
            );
        }

        return $items;
    }
}
