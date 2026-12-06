<?php

declare(strict_types=1);

namespace App\Modules\Players\Listeners;

use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Events\PlayerActivated;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Support\KitAvailability;

final class CreateKitDeliveries
{
    public function handle(PlayerActivated $event): void
    {
        $player = $event->player;
        $jacketAvailableFrom = KitAvailability::jacketAvailableFrom($player->activated_at)->toDateString();

        foreach (KitItem::cases() as $item) {
            KitDelivery::query()->firstOrCreate(
                [
                    'player_id' => $player->id,
                    'item' => $item,
                ],
                [
                    'delivered_at' => null,
                    'available_from' => $item === KitItem::Jacket ? $jacketAvailableFrom : null,
                ],
            );
        }
    }
}
