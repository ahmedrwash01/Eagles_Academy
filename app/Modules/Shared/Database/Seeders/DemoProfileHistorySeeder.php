<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Team;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Enums\TransferType;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Models\PlayerTransfer;
use App\Modules\Players\Support\KitAvailability;
use Illuminate\Support\Collection;

final class DemoProfileHistorySeeder
{
    /**
     * @param  Collection<int, Player>  $activePlayers
     * @param  Collection<int, Team>  $teams
     */
    public function seed(Collection $activePlayers, Collection $teams): void
    {
        $monthlyPlan = SubscriptionPlan::query()->where('code', 'monthly')->firstOrFail();
        $now = now();

        foreach ($activePlayers as $index => $player) {
            foreach (KitItem::cases() as $item) {
                $pending = $index < 9 && $item === KitItem::Jacket;
                KitDelivery::query()->create([
                    'player_id' => $player->id,
                    'item' => $item,
                    'delivered_at' => $pending ? null : ($player->activated_at ?? $now)->copy()->addDays(2),
                    'available_from' => $item === KitItem::Jacket
                        ? KitAvailability::jacketAvailableFrom($player->activated_at)->toDateString()
                        : null,
                ]);
            }

            PlayerTransfer::query()->create([
                'player_id' => $player->id,
                'type' => TransferType::Joined,
                'title' => 'انضمام للأكاديمية',
                'occurred_on' => ($player->joined_at ?? $now)->toDateString(),
                'to_team_id' => $player->team_id,
            ]);

            if ($index < 12) {
                $nextTeam = $teams[($index + 1) % $teams->count()];
                PlayerTransfer::query()->create([
                    'player_id' => $player->id,
                    'type' => $index % 2 === 0 ? TransferType::Promotion : TransferType::TeamChange,
                    'title' => $index % 2 === 0 ? 'ترقية للفئة الأعلى' : 'انتقال بين الفرق',
                    'details' => 'بناءً على تقييم الأداء الشهري',
                    'occurred_on' => $now->copy()->subDays(15 + $index)->toDateString(),
                    'from_team_id' => $player->team_id,
                    'to_team_id' => $nextTeam->id,
                ]);
            }

            if ($index < 18) {
                $dueOn = $now->copy()->subDays(9 + ($index % 15));
                Subscription::query()->create([
                    'player_id' => $player->id,
                    'plan_id' => $monthlyPlan->id,
                    'period_start' => $dueOn->copy()->startOfMonth()->toDateString(),
                    'period_end' => $dueOn->copy()->endOfMonth()->toDateString(),
                    'due_on' => $dueOn->toDateString(),
                    'amount' => $monthlyPlan->price,
                    'status' => SubscriptionStatus::Unpaid,
                ]);
            }
        }
    }
}
