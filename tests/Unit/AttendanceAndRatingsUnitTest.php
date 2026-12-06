<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Attendance\Services\ExpectedAttendees;
use App\Modules\Attendance\Support\AttendanceRules;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Lineup\Models\FixtureLineupPlayer;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Support\RatingPeriod;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Shared\Support\Season;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('attendance rules compute rate, handle zero records, and count excused in absences', function (): void {
    expect(AttendanceRules::rate(0, 0, 0))->toBeNull();
    expect(AttendanceRules::rate(17, 2, 1))->toBe(85.0);
    expect(AttendanceRules::absences(2, 1))->toBe(3);
});

test('rating period clips deadline to short months and detects overdue', function (): void {
    app(SettingsRepository::class)->set(SettingKey::RatingDeadlineDay, '31');
    $feb = CarbonImmutable::parse('2026-02-01');

    expect(RatingPeriod::deadline($feb)->toDateString())->toBe('2026-02-28');
    expect(RatingPeriod::isOverdue($feb, CarbonImmutable::parse('2026-02-28 23:00:00')))->toBeFalse();
    expect(RatingPeriod::isOverdue($feb, CarbonImmutable::parse('2026-03-01 00:01:00')))->toBeTrue();
});

test('season boundaries follow season_start_month setting', function (): void {
    app(SettingsRepository::class)->set(SettingKey::SeasonStartMonth, '9');

    expect(Season::start(CarbonImmutable::parse('2026-10-15'))->toDateString())->toBe('2026-09-01');
    expect(Season::start(CarbonImmutable::parse('2026-03-15'))->toDateString())->toBe('2025-09-01');
    expect(Season::end(CarbonImmutable::parse('2026-03-15'))->toDateString())->toBe('2026-08-31');
});

test('expected attendees resolves team, private, and fixture rosters', function (): void {
    $branch = Branch::factory()->create();
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    $teamA = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $teamB = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);

    $pA1 = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $teamA->id, 'status' => PlayerStatus::Active]);
    $pA2 = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $teamA->id, 'status' => PlayerStatus::Active]);
    Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $teamA->id, 'status' => PlayerStatus::Suspended]);
    $pB1 = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $teamB->id, 'status' => PlayerStatus::Active]);

    $teamSession = TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $teamA->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'type' => SessionType::Team]);
    $privateSession = TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => null, 'player_id' => $pA1->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'type' => SessionType::Private]);
    $friendly = Fixture::factory()->create(['branch_id' => $branch->id, 'team_id' => $teamA->id, 'opponent_team_id' => $teamB->id, 'pitch_id' => $pitch->id]);

    $expected = app(ExpectedAttendees::class);
    expect($expected->forSession($teamSession)->pluck('id')->all())->toEqualCanonicalizing([$pA1->id, $pA2->id]);
    expect($expected->forSession($privateSession)->pluck('id')->all())->toBe([$pA1->id]);
    expect($expected->forFixture($friendly)->pluck('id')->all())->toEqualCanonicalizing([$pA1->id, $pA2->id, $pB1->id]);

    FixtureLineupPlayer::query()->create(['fixture_id' => $friendly->id, 'player_id' => $pA1->id, 'slot_index' => 0]);
    expect($expected->forFixture($friendly)->pluck('id')->all())->toBe([$pA1->id]);
});
