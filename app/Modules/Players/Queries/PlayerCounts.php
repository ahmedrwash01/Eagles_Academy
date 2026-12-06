<?php

declare(strict_types=1);

namespace App\Modules\Players\Queries;

use App\Modules\Billing\Queries\LateSubscriptions;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;

final readonly class PlayerCounts
{
    public function __construct(
        private LateSubscriptions $lateSubscriptions,
        private PlayerSummary $playerSummary,
    ) {}

    /**
     * @return array{all: int, active: int, pending: int, late: int, kit_pending: int}
     */
    public function summary(): array
    {
        $grouped = Player::query()
            ->where('status', '!=', PlayerStatus::Rejected)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $all = 0;
        foreach ($grouped as $count) {
            $all += (int) $count;
        }

        return [
            'all' => $all,
            'active' => (int) ($grouped[PlayerStatus::Active->value] ?? 0),
            'pending' => (int) ($grouped[PlayerStatus::Pending->value] ?? 0),
            'late' => $this->lateSubscriptions->latePlayerCount(),
            'kit_pending' => $this->playerSummary->kitsPendingSummary()['count'],
        ];
    }
}
