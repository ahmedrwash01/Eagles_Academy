<?php

declare(strict_types=1);

namespace App\Modules\Players\Database\Factories;

use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KitDelivery>
 */
final class KitDeliveryFactory extends Factory
{
    protected $model = KitDelivery::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'player_id' => Player::factory(),
            'item' => KitItem::Training,
            'delivered_at' => null,
        ];
    }
}
