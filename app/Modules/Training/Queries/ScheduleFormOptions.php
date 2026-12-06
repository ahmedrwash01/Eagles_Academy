<?php

declare(strict_types=1);

namespace App\Modules\Training\Queries;

use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Training\Models\Pitch;
use Illuminate\Support\Collection;

final class ScheduleFormOptions
{
    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * @return array{
     *     teams: Collection<int, Team>,
     *     coaches: Collection<int, Coach>,
     *     pitches: Collection<int, Pitch>,
     *     competitions: Collection<int, Competition>,
     *     players: Collection<int, Player>,
     *     defaultMinutes: int
     * }
     */
    public function fetch(): array
    {
        return [
            'teams' => Team::query()->orderBy('age_min')->get(['id', 'coach_id', 'default_pitch_id', 'name_ar', 'name_en']),
            'coaches' => Coach::query()->orderBy('name')->get(['id', 'name']),
            'pitches' => Pitch::query()->orderBy('name_ar')->get(['id', 'name_ar', 'name_en']),
            'competitions' => Competition::query()->orderBy('name_ar')->get(['id', 'name_ar', 'name_en']),
            'players' => Player::query()->where('status', PlayerStatus::Active)->orderBy('name')->get(['id', 'name', 'team_id']),
            'defaultMinutes' => max(15, $this->settings->int(SettingKey::DefaultSessionMinutes)),
        ];
    }
}
