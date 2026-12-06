<?php

declare(strict_types=1);

namespace App\Modules\Academy\Queries;

use App\Modules\Academy\Models\Team;
use App\Modules\Academy\Support\AgeRangeLabel;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Queries\TeamTrainingDays;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class TeamsOverview
{
    public function __construct(private readonly TeamTrainingDays $trainingDays) {}

    /**
     * @return Collection<int, array{
     *     team: Team,
     *     ageRange: string,
     *     playersCount: int,
     *     trainingDays: string,
     *     pitchName: string,
     *     competitionsLabel: string
     * }>
     */
    public function fetch(): Collection
    {
        $teams = Team::query()
            ->with([
                'coach:id,name',
                'defaultPitch:id,name_ar,name_en',
                'competitions:id,name_ar,name_en',
            ])
            ->withCount([
                'players as active_players_count' => static function (Builder $query): void {
                    $query->whereIn('status', [
                        PlayerStatus::Active,
                        PlayerStatus::Suspended,
                        PlayerStatus::Frozen,
                    ]);
                },
            ])
            ->orderBy('age_min')
            ->orderBy('name_ar')
            ->get();

        if ($teams->isEmpty()) {
            return collect();
        }

        $schedules = $this->trainingDays->forTeams($teams->pluck('id')->all());

        return $teams->map(function (Team $team) use ($schedules): array {
            $competitions = $team->competitions->pluck('name')->implode('، ');

            return [
                'team' => $team,
                'ageRange' => AgeRangeLabel::format($team->age_min, $team->age_max),
                'playersCount' => (int) ($team->getAttribute('active_players_count') ?? 0),
                'trainingDays' => TeamTrainingDays::format($schedules[$team->id] ?? null),
                'pitchName' => $team->defaultPitch->name ?? '—',
                'competitionsLabel' => $competitions !== '' ? $competitions : '—',
            ];
        });
    }
}
