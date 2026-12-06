<?php

declare(strict_types=1);

namespace App\Modules\Players\Profile\Sections;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Profile\Contracts\ProfileSection;
use App\Modules\Players\Profile\Enums\ProfileSlot;
use App\Modules\Players\Queries\TeamTrainingDays;
use App\Modules\Players\Support\PlayerAge;

final readonly class PersonalDataSection implements ProfileSection
{
    public function __construct(
        private TeamTrainingDays $trainingDays,
    ) {}

    public function key(): string
    {
        return 'personal-data';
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
        return 10;
    }

    public function view(): string
    {
        return 'players::sections.personal-data';
    }

    public function data(Player $player): array
    {
        $schedules = $player->team_id !== null
            ? $this->trainingDays->forTeams([$player->team_id])
            : [];

        $siblings = Player::query()
            ->where('guardian_id', $player->guardian_id)
            ->where('id', '!=', $player->id)
            ->orderBy('name')
            ->get(['id', 'name']);

        return [
            'player' => $player,
            'ageLabel' => PlayerAge::label(PlayerAge::years($player->birth_date)),
            'trainingLabel' => TeamTrainingDays::format($player->team_id !== null ? ($schedules[$player->team_id] ?? null) : null),
            'siblings' => $siblings,
        ];
    }
}
