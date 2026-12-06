<?php

declare(strict_types=1);

namespace App\Modules\Players\Database\Factories;

use App\Modules\Players\Enums\TransferType;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Models\PlayerTransfer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlayerTransfer>
 */
final class PlayerTransferFactory extends Factory
{
    protected $model = PlayerTransfer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'player_id' => Player::factory(),
            'type' => TransferType::Other,
            'title' => 'Squad assignment',
            'details' => null,
            'occurred_on' => now()->toDateString(),
            'from_team_id' => null,
            'to_team_id' => null,
            'created_by' => null,
        ];
    }
}
