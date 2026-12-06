<?php

declare(strict_types=1);

namespace App\Modules\Players\Profile\Sections;

use App\Modules\Academy\Models\Team;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Players\Enums\TransferType;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Profile\Contracts\ProfileSection;
use App\Modules\Players\Profile\Enums\ProfileSlot;

final class TransfersSection implements ProfileSection
{
    public function key(): string
    {
        return 'transfers';
    }

    public function page(): PageKey
    {
        return PageKey::Players;
    }

    public function slot(): ProfileSlot
    {
        return ProfileSlot::Bottom;
    }

    public function order(): int
    {
        return 20;
    }

    public function view(): string
    {
        return 'players::sections.transfers';
    }

    public function data(Player $player): array
    {
        $transfers = $player->transfers()
            ->with(['fromTeam:id,name_ar,name_en', 'toTeam:id,name_ar,name_en'])
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->get();

        $teams = Team::query()
            ->orderBy('age_min')
            ->get(['id', 'name_ar', 'name_en', 'birth_year']);

        return [
            'player' => $player,
            'transfers' => $transfers,
            'teams' => $teams,
            'types' => TransferType::cases(),
        ];
    }
}
