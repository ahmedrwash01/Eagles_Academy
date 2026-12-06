<?php

declare(strict_types=1);

namespace App\Modules\Billing\Profile;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Billing\Queries\PlayerLedger;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Profile\Contracts\ProfileSection;
use App\Modules\Players\Profile\Enums\ProfileSlot;

final readonly class PaymentsSection implements ProfileSection
{
    public function __construct(
        private PlayerLedger $ledger,
    ) {}

    public function key(): string
    {
        return 'payments';
    }

    public function page(): PageKey
    {
        return PageKey::Subscriptions;
    }

    public function slot(): ProfileSlot
    {
        return ProfileSlot::Bottom;
    }

    public function order(): int
    {
        return 10;
    }

    public function view(): string
    {
        return 'billing::sections.payments';
    }

    public function data(Player $player): array
    {
        return array_merge(
            $this->ledger->forPlayer($player, 10),
            [
                'activeFreeze' => SubscriptionFreeze::query()
                    ->where('player_id', $player->id)
                    ->whereNull('ended_at')
                    ->latest('id')
                    ->first(),
            ],
        );
    }
}
