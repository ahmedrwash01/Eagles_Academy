<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Queries;

use App\Modules\Lineup\Enums\Formation;
use App\Modules\Lineup\Models\FixtureLineupPlayer;
use App\Modules\Lineup\Models\LineupFormation;
use App\Modules\Lineup\Support\FormationLayout;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Fixture;

final class LineupEditorData
{
    public function __construct(private readonly EligiblePlayers $eligiblePlayers) {}

    /**
     * @return array<string, mixed>
     */
    public function fetch(Fixture $fixture): array
    {
        $fixture->load([
            'team:id,name_ar,name_en,coach_id',
            'opponentTeam:id,name_ar,name_en',
            'competition:id,name_ar,name_en',
            'pitch:id,name_ar,name_en',
            'lineupUpdater:id,name',
            'lineupPlayers:id,fixture_id,player_id,slot_index,bench_order',
        ]);

        $upcomingFixtures = Fixture::query()
            ->notCancelled()
            ->with(['team:id,name_ar,name_en', 'opponentTeam:id,name_ar,name_en'])
            ->where('kickoff_at', '>=', now()->startOfDay())
            ->orderBy('kickoff_at')
            ->get(['id', 'team_id', 'opponent', 'opponent_team_id', 'kickoff_at', 'lineup_status']);

        $groups = $this->eligiblePlayers->forFixture($fixture);
        $eligibleIds = $groups['eligible']->pluck('id')->all();
        $assigned = $fixture->lineupPlayers->whereIn('player_id', $eligibleIds);

        $slots = array_fill(0, 11, null);
        $benchIds = [];
        $assignedIds = [];

        foreach ($assigned->whereNotNull('slot_index')->sortBy('slot_index') as $row) {
            /** @var FixtureLineupPlayer $row */
            if ($row->slot_index !== null && $row->slot_index >= 0 && $row->slot_index <= 10) {
                $slots[$row->slot_index] = $row->player_id;
                $assignedIds[] = $row->player_id;
            }
        }

        foreach ($assigned->whereNull('slot_index')->sortBy('bench_order') as $row) {
            /** @var FixtureLineupPlayer $row */
            $benchIds[] = $row->player_id;
            $assignedIds[] = $row->player_id;
        }

        foreach ($groups['eligible'] as $player) {
            if (! in_array($player->id, $assignedIds, true)) {
                $benchIds[] = $player->id;
            }
        }

        $dbFormations = LineupFormation::activeList();
        $formations = $dbFormations->isNotEmpty()
            ? $dbFormations->map(static fn (LineupFormation $f): array => ['id' => $f->id, 'name' => $f->name])->all()
            : array_map(static fn (Formation $c): array => ['id' => null, 'name' => $c->value], Formation::cases());

        $formationNames = array_column($formations, 'name');
        $formationName = in_array($fixture->formation, $formationNames, true)
            ? $fixture->formation
            : ($formationNames[0] ?? Formation::FourThreeThree->value);

        $layouts = [];
        foreach ($formationNames as $name) {
            $layouts[$name] = FormationLayout::slots($name);
        }

        $playersById = $groups['eligible']->mapWithKeys(static fn (Player $p): array => [
            $p->id => [
                'id' => $p->id,
                'name' => $p->name,
                'jersey' => $p->jersey_number,
                'position' => $p->position ? __($p->position->labelKey()) : '',
            ],
        ])->all();

        return [
            'fixture' => $fixture,
            'upcomingFixtures' => $upcomingFixtures,
            'unavailable' => $groups['unavailable'],
            'formation' => $formationName,
            'formations' => $formations,
            'layouts' => $layouts,
            'isLocked' => $fixture->kickoff_at->isPast() || $fixture->cancelled_at !== null,
            'initialState' => [
                'formation' => $formationName,
                'slots' => $slots,
                'bench' => $benchIds,
                'players' => $playersById,
            ],
        ];
    }
}
