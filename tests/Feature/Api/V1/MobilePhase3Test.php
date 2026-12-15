<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Models\RatingCriterion;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Models\Setting;
use App\Modules\Training\Enums\LineupStatus;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves coach today, roster, attendance, evaluations, lineup, and parent schedule/attendance/evaluation', function (): void {
    $branch = Branch::factory()->create(['is_active' => true]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);

    $coachUser = User::factory()->create(['phone' => '01077771111', 'is_active' => true]);
    $coach = Coach::factory()->create([
        'branch_id' => $branch->id,
        'user_id' => $coachUser->id,
        'phone' => '01077771111',
    ]);

    $otherCoachUser = User::factory()->create(['phone' => '01077772222', 'is_active' => true]);
    $otherCoach = Coach::factory()->create([
        'branch_id' => $branch->id,
        'user_id' => $otherCoachUser->id,
        'phone' => '01077772222',
    ]);

    $team = Team::factory()->create([
        'branch_id' => $branch->id,
        'coach_id' => $coach->id,
        'default_pitch_id' => $pitch->id,
    ]);

    $guardian = Guardian::factory()->create(['phone' => '01088881111']);
    $player = Player::factory()->create([
        'branch_id' => $branch->id,
        'guardian_id' => $guardian->id,
        'team_id' => $team->id,
        'status' => PlayerStatus::Active,
    ]);

    $session = TrainingSession::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'coach_id' => $coach->id,
        'pitch_id' => $pitch->id,
        'type' => SessionType::Team,
        'starts_at' => now('Africa/Cairo')->addHour()->utc(),
        'ends_at' => now('Africa/Cairo')->addHours(2)->utc(),
    ]);

    $fixture = Fixture::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'pitch_id' => $pitch->id,
        'kickoff_at' => now('Africa/Cairo')->addDays(2)->utc(),
        'lineup_status' => LineupStatus::None,
    ]);

    $c1 = RatingCriterion::factory()->create(['name_ar' => 'المهارة', 'name_en' => 'Skill']);
    $c2 = RatingCriterion::factory()->create(['name_ar' => 'اللياقة', 'name_en' => 'Fitness']);

    // Disable coach direct publish to test draft fallback
    Setting::query()->updateOrCreate(
        ['key' => SettingKey::CoachCanPublishLineup->value],
        ['value' => '0'],
    );
    Setting::query()->updateOrCreate(
        ['key' => SettingKey::RatingDeadlineDay->value],
        ['value' => '31'],
    );

    $coachToken = $coachUser->createToken('mobile-coach', ['role:coach'])->plainTextToken;
    $otherCoachToken = $otherCoachUser->createToken('mobile-coach', ['role:coach'])->plainTextToken;
    $parentToken = $guardian->createToken('mobile-parent', ['role:parent'])->plainTextToken;

    // Parent has no evaluation yet -> 404
    $this->withToken($parentToken)
        ->getJson("/api/v1/players/{$player->id}/evaluation")
        ->assertNotFound();

    // Coach today & roster
    $this->app['auth']->forgetGuards();
    $this->withToken($coachToken)
        ->getJson('/api/v1/coach/today')
        ->assertOk()
        ->assertJsonPath('data.stats.sessions_today', 1)
        ->assertJsonPath('data.stats.players', 1)
        ->assertJsonPath('data.stats.pending_evaluations', 1);

    $this->withToken($coachToken)
        ->getJson("/api/v1/coach/sessions/{$session->id}/roster")
        ->assertOk()
        ->assertJsonPath('data.players.0.id', (string) $player->id);

    // Other coach is blocked from this session
    $this->app['auth']->forgetGuards();
    $this->withToken($otherCoachToken)
        ->getJson("/api/v1/coach/sessions/{$session->id}/roster")
        ->assertForbidden();

    // Coach marks attendance (session starts in 1h -> wait: window is 30 min before start!)
    // Move session start to 10 min ago so it is started and within the same day
    $session->forceFill(['starts_at' => now('Africa/Cairo')->subMinutes(10)->utc()])->save();

    $this->app['auth']->forgetGuards();
    $this->withToken($coachToken)
        ->postJson("/api/v1/coach/sessions/{$session->id}/attendance", [
            'marks' => [(string) $player->id => 'present'],
        ])
        ->assertOk()
        ->assertJsonStructure(['message']);

    // Coach pending evaluations & submit evaluation
    $this->withToken($coachToken)
        ->getJson('/api/v1/coach/evaluations/pending')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->withToken($coachToken)
        ->postJson('/api/v1/coach/evaluations', [
            'player_id' => (string) $player->id,
            'scores' => [
                (string) $c1->id => 8,
                (string) $c2->id => 9,
            ],
            'note' => 'Great effort',
        ])
        ->assertCreated()
        ->assertJsonPath('data.overall', 8.5);

    // Coach lineup (published=true falls back to draft when CoachCanPublishLineup=0)
    $this->withToken($coachToken)
        ->putJson("/api/v1/coach/matches/{$fixture->id}/lineup", [
            'formation' => '4-3-3',
            'starters' => [['id' => (string) $player->id]],
            'bench' => [],
            'published' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.published', false)
        ->assertJsonPath('data.starters.0.id', (string) $player->id);

    $this->withToken($coachToken)
        ->getJson("/api/v1/coach/matches/{$fixture->id}/lineup")
        ->assertOk()
        ->assertJsonPath('data.formation', '4-3-3');

    // Parent schedule, attendance, and evaluation
    $this->app['auth']->forgetGuards();
    $today = now('Africa/Cairo')->toDateString();
    $this->withToken($parentToken)
        ->getJson("/api/v1/players/{$player->id}/schedule?from={$today}&to={$today}")
        ->assertOk()
        ->assertJsonPath('data.0.attendance', 'present');

    $nowCairo = now('Africa/Cairo');
    $this->withToken($parentToken)
        ->getJson("/api/v1/players/{$player->id}/attendance?year={$nowCairo->year}&month={$nowCairo->month}")
        ->assertOk()
        ->assertJsonPath('data.present', 1);

    $this->withToken($parentToken)
        ->getJson("/api/v1/players/{$player->id}/evaluation")
        ->assertOk()
        ->assertJsonPath('data.overall', 8.5)
        ->assertJsonCount(2, 'data.skills');
});
