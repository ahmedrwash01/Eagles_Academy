<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Lineup\Enums\Formation;
use App\Modules\Lineup\Models\FixtureLineupPlayer;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\Position;
use App\Modules\Players\Enums\RegistrationSource;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Enums\LineupStatus;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use Illuminate\Database\Seeder;

final class FixturesAndLineupSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::query()->where('is_active', true)->orderBy('sort_order')->first()
            ?? Branch::query()->orderBy('id')->first();

        if ($branch === null) {
            return;
        }

        $teams = Team::withoutGlobalScopes()
            ->where('branch_id', $branch->id)
            ->orderBy('id')
            ->get();

        if ($teams->isEmpty()) {
            $this->call(PublicSiteDemoSeeder::class);
            $teams = Team::withoutGlobalScopes()->where('branch_id', $branch->id)->orderBy('id')->get();
        }

        $pitch = Pitch::withoutGlobalScopes()->where('branch_id', $branch->id)->orderBy('id')->first();
        $userId = User::query()->orderBy('id')->value('id');

        $competition = Competition::query()->firstOrCreate(
            ['name_ar' => 'دوري منطقة القاهرة الكبرى'],
            [
                'name_en' => 'Greater Cairo Regional League',
                'season' => '2026',
                'status' => 'active',
                'is_published' => true,
            ]
        );

        $guardian = Guardian::query()->first()
            ?? Guardian::query()->create([
                'phone' => '01099887766',
                'name' => 'أحمد عبد الرحمن',
                'password' => 'password123',
                'must_change_password' => false,
            ]);

        // Ensure the primary teams have enough active players (at least 15) for full 11+bench lineups.
        $sampleNames = [
            'يوسف أشرف', 'أحمد حسام', 'عمر محمود', 'كريم طارق', 'زياد وليد',
            'حمزة مصطفى', 'سيف الدين خالد', 'مالك إبراهيم', 'أنس محمد', 'آدم شريف',
            'ياسين عمرو', 'بلال هاني', 'تيمور سامح', 'راشد أيمن', 'معاذ ناصر',
        ];
        $positions = [
            Position::Goalkeeper,
            Position::Defender,
            Position::Defender,
            Position::Defender,
            Position::Defender,
            Position::Midfielder,
            Position::Midfielder,
            Position::Midfielder,
            Position::Winger,
            Position::Winger,
            Position::Striker,
            Position::Defender,
            Position::Midfielder,
            Position::Winger,
            Position::Striker,
        ];

        foreach ($teams->take(4) as $team) {
            $existingCount = Player::withoutGlobalScopes()
                ->where('team_id', $team->id)
                ->where('status', PlayerStatus::Active->value)
                ->count();

            for ($i = $existingCount; $i < 15; $i++) {
                Player::withoutGlobalScopes()->create([
                    'branch_id' => $branch->id,
                    'guardian_id' => $guardian->id,
                    'team_id' => $team->id,
                    'name' => $sampleNames[$i % count($sampleNames)].' ('.$team->id.')',
                    'birth_date' => now()->subYears(max(7, $team->age_min + 1))->toDateString(),
                    'position' => $positions[$i % count($positions)],
                    'jersey_number' => $i + 1,
                    'status' => PlayerStatus::Active,
                    'registered_via' => RegistrationSource::Manual,
                ]);
            }
        }

        $primaryTeam = $teams->first();
        $secondTeam = $teams->get(1) ?? $primaryTeam;
        $thirdTeam = $teams->get(2) ?? $primaryTeam;

        $fixturesData = [
            [
                'team' => $primaryTeam,
                'opponent' => 'أكاديمية الأهلي - مدينة نصر',
                'kickoff_at' => now()->addDay()->setTime(17, 0),
                'duration_minutes' => 70,
                'venue_note' => 'الملعب الرئيسي - مدينة العبور',
                'lineup_status' => LineupStatus::Published,
                'formation' => Formation::FourThreeThree->value,
                'our_score' => null,
                'opponent_score' => null,
                'result_recorded_at' => null,
                'seed_lineup' => true,
                'bench_count' => 4,
            ],
            [
                'team' => $secondTeam,
                'opponent' => 'أكاديمية وادي دجلة',
                'kickoff_at' => now()->addDays(4)->setTime(18, 30),
                'duration_minutes' => 80,
                'venue_note' => 'ملعب التدريب السباعي',
                'lineup_status' => LineupStatus::Draft,
                'formation' => Formation::FourFourTwo->value,
                'our_score' => null,
                'opponent_score' => null,
                'result_recorded_at' => null,
                'seed_lineup' => true,
                'bench_count' => 3,
            ],
            [
                'team' => $thirdTeam,
                'opponent' => 'نادي العبور الرياضي',
                'kickoff_at' => now()->addDays(7)->setTime(19, 0),
                'duration_minutes' => 90,
                'venue_note' => 'مباراة ودية تحضيرية',
                'lineup_status' => LineupStatus::None,
                'formation' => Formation::FourThreeThree->value,
                'our_score' => null,
                'opponent_score' => null,
                'result_recorded_at' => null,
                'seed_lineup' => false,
                'bench_count' => 0,
            ],
            [
                'team' => $primaryTeam,
                'opponent' => 'أكاديمية المقاولون العرب',
                'kickoff_at' => now()->subDays(5)->setTime(17, 30),
                'duration_minutes' => 70,
                'venue_note' => 'الجولة الثالثة - الدوري',
                'lineup_status' => LineupStatus::Published,
                'formation' => Formation::FourTwoThreeOne->value,
                'our_score' => 3,
                'opponent_score' => 1,
                'result_recorded_at' => now()->subDays(5)->setTime(19, 0),
                'seed_lineup' => true,
                'bench_count' => 4,
            ],
        ];

        foreach ($fixturesData as $data) {
            /** @var Team $team */
            $team = $data['team'];

            $fixture = Fixture::withoutGlobalScopes()->firstOrCreate(
                [
                    'branch_id' => $branch->id,
                    'team_id' => $team->id,
                    'opponent' => $data['opponent'],
                ],
                [
                    'competition_id' => $competition->id,
                    'kickoff_at' => $data['kickoff_at'],
                    'duration_minutes' => $data['duration_minutes'],
                    'pitch_id' => $team->default_pitch_id ?? $pitch?->id,
                    'venue_note' => $data['venue_note'],
                    'lineup_status' => $data['lineup_status'],
                    'formation' => $data['formation'],
                    'lineup_version' => $data['seed_lineup'] ? 1 : 0,
                    'lineup_updated_at' => $data['seed_lineup'] ? now() : null,
                    'lineup_updated_by' => $data['seed_lineup'] ? $userId : null,
                    'lineup_updated_via' => $data['seed_lineup'] ? 'web' : null,
                    'our_score' => $data['our_score'],
                    'opponent_score' => $data['opponent_score'],
                    'result_recorded_at' => $data['result_recorded_at'],
                ]
            );

            if ($data['seed_lineup'] && $fixture->lineupPlayers()->count() === 0) {
                $players = Player::withoutGlobalScopes()
                    ->where('team_id', $team->id)
                    ->where('status', PlayerStatus::Active->value)
                    ->orderBy('id')
                    ->limit(11 + $data['bench_count'])
                    ->get();

                foreach ($players->take(11)->values() as $slotIndex => $player) {
                    FixtureLineupPlayer::query()->create([
                        'fixture_id' => $fixture->id,
                        'player_id' => $player->id,
                        'slot_index' => $slotIndex,
                        'bench_order' => null,
                    ]);
                }

                foreach ($players->slice(11)->values() as $benchIdx => $player) {
                    FixtureLineupPlayer::query()->create([
                        'fixture_id' => $fixture->id,
                        'player_id' => $player->id,
                        'slot_index' => null,
                        'bench_order' => $benchIdx + 1,
                    ]);
                }
            }
        }
    }
}
