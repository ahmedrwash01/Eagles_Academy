<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;

final readonly class SiblingDiscount
{
    public function __construct(private BillingRulesProvider $rules) {}

    /**
     * @return array{discount: string, net: string}
     */
    public function forPlayer(Player $player, string|float $amount): array
    {
        $cents = (int) round(((float) $amount) * 100);
        $percent = $this->rules->get()->siblingDiscountPercent;

        if ($percent <= 0 || ! $this->isDiscountEligible($player)) {
            return [
                'discount' => '0.00',
                'net' => number_format($cents / 100, 2, '.', ''),
            ];
        }

        $discountCents = (int) round($cents * ($percent / 100));
        $netCents = max(0, $cents - $discountCents);

        return [
            'discount' => number_format($discountCents / 100, 2, '.', ''),
            'net' => number_format($netCents / 100, 2, '.', ''),
        ];
    }

    private function isDiscountEligible(Player $player): bool
    {
        $earliestActive = Player::withoutBranchScope()
            ->where('guardian_id', $player->guardian_id)
            ->whereIn('status', [PlayerStatus::Active, PlayerStatus::Frozen])
            ->orderByRaw('CASE WHEN activated_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('activated_at')
            ->orderBy('id')
            ->value('id');

        if ($earliestActive === null) {
            return false;
        }

        return (int) $earliestActive !== $player->id;
    }
}
