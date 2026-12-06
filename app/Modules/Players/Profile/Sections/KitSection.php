<?php

declare(strict_types=1);

namespace App\Modules\Players\Profile\Sections;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Profile\Contracts\ProfileSection;
use App\Modules\Players\Profile\Enums\ProfileSlot;

final class KitSection implements ProfileSection
{
    public function key(): string
    {
        return 'kit';
    }

    public function page(): PageKey
    {
        return PageKey::Players;
    }

    public function slot(): ProfileSlot
    {
        return ProfileSlot::Top;
    }

    public function order(): int
    {
        return 30;
    }

    public function view(): string
    {
        return 'players::sections.kit';
    }

    public function data(Player $player): array
    {
        return [
            'player' => $player,
            'deliveries' => $player->kitDeliveries->sortBy('item.value')->values(),
        ];
    }
}
