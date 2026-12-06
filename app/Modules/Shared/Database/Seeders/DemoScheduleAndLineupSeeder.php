<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Shared\Support\AcademyWeek;
use App\Modules\Training\Enums\LineupStatus;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Collection;

final class DemoScheduleAndLineupSeeder
{
    /**
     * @param  Collection<int, Coach>  $coaches
     * @param  Collection<int, Team>  $teams
     * @param  Collection<int, Pitch>  $pitches
     */
    public function seed(Branch $branch, Collection $coaches, Collection $teams, Collection $pitches): void
    {
        if (TrainingSession::withoutBranchScope()->where('branch_id', $branch->id)->exists()) {
            return;
        }

        $this->seedSessionsAcrossWeeks($branch, $coaches, $teams, $pitches);
        $this->seedFixtures($branch, $coaches, $teams, $pitches);
    }

    /**
     * @param  Collection<int, Coach>  $coaches
     * @param  Collection<int, Team>  $teams
     * @param  Collection<int, Pitch>  $pitches
     */
    private function seedSessionsAcrossWeeks(Branch $branch, Collection $coaches, Collection $teams, Collection $pitches): void
    {
        $now = now();
        $week = AcademyWeek::forDate($now);

        TrainingSession::withoutBranchScope()->create([
            'branch_id' => $branch->id,
            'team_id' => $teams[1]->id,
            'coach_id' => $teams[1]->coach_id ?? $coaches[1]->id,
            'pitch_id' => $pitches[0]->id,
            'type' => SessionType::Team,
            'starts_at' => $now->copy()->subMinutes(20),
            'ends_at' => $now->copy()->addMinutes(40),
        ]);

        foreach ([-2, -1, 0, 1, 2] as $weekOffset) {
            $weekStart = $week->start->addWeeks($weekOffset);
            foreach ($teams as $idx => $team) {
                $pitchIndex = $idx % $pitches->count();
                $hour = 16 + (int) floor($idx / 3) * 2;
                $start = $weekStart->addDays($idx % 5)->setTime($hour, 0);

                if ($start->isSameDay($now) && $pitchIndex === 0) {
                    $start = $start->setTime(20, 0);
                }

                TrainingSession::withoutBranchScope()->create([
                    'branch_id' => $branch->id,
                    'team_id' => $team->id,
                    'coach_id' => $team->coach_id ?? $coaches[0]->id,
                    'pitch_id' => $pitches[$pitchIndex]->id,
                    'type' => $idx === 7 ? SessionType::Goalkeepers : SessionType::Team,
                    'starts_at' => $start,
                    'ends_at' => $start->addMinutes(90),
                ]);
            }
        }

        TrainingSession::withoutBranchScope()->create([
            'branch_id' => $branch->id,
            'team_id' => null,
            'coach_id' => $coaches[0]->id,
            'pitch_id' => $pitches[2]->id,
            'type' => SessionType::Private,
            'starts_at' => $week->start->addDays(4)->setTime(14, 0),
            'ends_at' => $week->start->addDays(4)->setTime(15, 0),
        ]);
    }

    /**
     * @param  Collection<int, Coach>  $coaches
     * @param  Collection<int, Team>  $teams
     * @param  Collection<int, Pitch>  $pitches
     */
    private function seedFixtures(Branch $branch, Collection $coaches, Collection $teams, Collection $pitches): void
    {
        if (Fixture::withoutBranchScope()->where('branch_id', $branch->id)->exists()) {
            return;
        }

        $areaLeague = Competition::query()->firstOrCreate(['name_en' => 'Area League'], ['name_ar' => 'دوري القطاعات']);
        $week = AcademyWeek::forDate(now());

        $mainFixture = Fixture::withoutBranchScope()->create([
            'branch_id' => $branch->id,
            'team_id' => $teams[3]->id,
            'opponent' => 'نادي وادي دجلة',
            'competition_id' => $areaLeague->id,
            'kickoff_at' => $week->start->addWeek()->setTime(11, 0),
            'duration_minutes' => 90,
            'pitch_id' => $pitches[0]->id,
            'lineup_status' => LineupStatus::Draft,
            'formation' => '4-3-3',
            'lineup_version' => 1,
            'lineup_updated_at' => now()->subHours(2),
            'lineup_updated_by' => $coaches[0]->user_id,
            'lineup_updated_via' => 'dashboard',
        ]);

        Fixture::withoutBranchScope()->create([
            'branch_id' => $branch->id,
            'team_id' => $teams[3]->id,
            'opponent_team_id' => $teams[4]->id,
            'kickoff_at' => $week->start->addDays(6)->setTime(15, 30),
            'duration_minutes' => 90,
            'pitch_id' => $pitches[1]->id,
            'lineup_status' => LineupStatus::None,
        ]);

        Fixture::withoutBranchScope()->create([
            'branch_id' => $branch->id,
            'team_id' => $teams[0]->id,
            'opponent' => 'نادي إنبي',
            'competition_id' => $areaLeague->id,
            'kickoff_at' => $week->start->subWeek()->setTime(14, 0),
            'duration_minutes' => 90,
            'pitch_id' => $pitches[0]->id,
            'lineup_status' => LineupStatus::Published,
        ]);

        app(DemoLineupSeeder::class)->seed($branch, $teams[3], $mainFixture);
    }
}
