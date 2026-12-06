<?php

declare(strict_types=1);

namespace App\Modules\Players\Queries;

use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Models\Payment;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Collection;

final class PlayerSummary
{
    public function activeCount(): int
    {
        return Player::query()->where('status', PlayerStatus::Active)->count();
    }

    public function activatedThisMonthCount(): int
    {
        return Player::query()
            ->where('status', PlayerStatus::Active)
            ->whereBetween('activated_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();
    }

    public function pendingCount(): int
    {
        return Player::query()->where('status', PlayerStatus::Pending)->count();
    }

    /**
     * @return Collection<int, array{player: Player, payment: Payment|null}>
     */
    public function pendingLatest(int $limit = 4): Collection
    {
        $players = Player::query()
            ->with('guardian:id,name,phone')
            ->where('status', PlayerStatus::Pending)
            ->latest('created_at')
            ->limit($limit)
            ->get();

        if ($players->isEmpty()) {
            return collect();
        }

        $payments = Payment::query()
            ->whereIn('player_id', $players->pluck('id'))
            ->where('purpose', PaymentPurpose::Registration)
            ->latest('id')
            ->get()
            ->unique('player_id')
            ->keyBy('player_id');

        return $players->map(fn (Player $player): array => [
            'player' => $player,
            'payment' => $payments->get($player->id),
        ]);
    }

    /**
     * @return array{count: int, sizes: list<int>}
     */
    public function kitsPendingSummary(): array
    {
        $query = Player::query()
            ->where('status', PlayerStatus::Active)
            ->whereHas('kitDeliveries', fn ($q) => $q->whereNull('delivered_at'));

        $count = (clone $query)->count();
        $sizes = (clone $query)
            ->whereNotNull('kit_size')
            ->distinct()
            ->orderBy('kit_size')
            ->pluck('kit_size')
            ->map(fn (mixed $size): int => (int) $size)
            ->values()
            ->all();

        return [
            'count' => $count,
            'sizes' => $sizes,
        ];
    }
}
