<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Lineup\Enums\Formation;
use App\Modules\Lineup\Support\FormationLayout;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Shared\Support\AcademyWeek;
use App\Modules\Training\Actions\CreateSession;
use App\Modules\Training\DTOs\SessionData;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Exceptions\ScheduleConflictException;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Queries\PitchOccupancy;
use App\Modules\Training\Services\ConflictDetector;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('conflict detector catches pitch, coach, player, and fixture overlaps while allowing back-to-back and cancelled', function (): void {
    $branch = Branch::factory()->create();
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $otherCoach = Coach::factory()->create(['branch_id' => $branch->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    $otherPitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);

    $start = CarbonImmutable::parse('2026-12-05 16:00:00');
    $end = CarbonImmutable::parse('2026-12-05 17:30:00');

    TrainingSession::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'coach_id' => $coach->id,
        'pitch_id' => $pitch->id,
        'type' => SessionType::Team,
        'starts_at' => $start,
        'ends_at' => $end,
    ]);

    TrainingSession::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'coach_id' => $otherCoach->id,
        'pitch_id' => $otherPitch->id,
        'starts_at' => $start->addHours(4),
        'ends_at' => $end->addHours(4),
        'cancelled_at' => now(),
    ]);

    $detector = app(ConflictDetector::class);

    expect($detector->detect($end, $end->addMinutes(60), $pitch->id, $coach->id, $player->id))->toBe([]);
    expect($detector->detect($start->addHours(4), $end->addHours(4), $otherPitch->id, $otherCoach->id))->toBe([]);

    $conflicts = $detector->detect($start->addMinutes(30), $end->addMinutes(30), $pitch->id, $coach->id, $player->id);
    expect(array_column($conflicts, 'type'))->toBe(['pitch', 'coach', 'player']);

    Fixture::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'pitch_id' => $otherPitch->id,
        'kickoff_at' => $start->addDays(1),
        'duration_minutes' => 90,
    ]);

    $fixtureConflicts = $detector->detect($start->addDays(1), $start->addDays(1)->addMinutes(60), $otherPitch->id, $coach->id);
    expect(array_column($fixtureConflicts, 'type'))->toBe(['pitch', 'coach']);
});

test('formation layout computes 11 valid slots with 1 goalkeeper for all formations', function (): void {
    foreach (Formation::cases() as $formation) {
        $slots = FormationLayout::slots($formation);

        expect($slots)->toHaveCount(11);
        expect($slots[0]['role'])->toBe('GK');
        expect(collect($slots)->where('role', 'GK'))->toHaveCount(1);

        foreach ($slots as $idx => $slot) {
            expect($slot['index'])->toBe($idx);
            expect($slot['x'])->toBeGreaterThan(0)->toBeLessThan(100);
            expect($slot['y'])->toBeGreaterThan(0)->toBeLessThan(100);
        }
    }
});

test('pitch occupancy sums weekly booked minutes and caps at 100 percent', function (): void {
    $branch = Branch::factory()->create();
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $week = AcademyWeek::forDate(CarbonImmutable::parse('2026-12-01'));

    for ($day = 0; $day < 7; $day++) {
        TrainingSession::factory()->create([
            'branch_id' => $branch->id,
            'team_id' => $team->id,
            'coach_id' => $coach->id,
            'pitch_id' => $pitch->id,
            'starts_at' => $week->start->addDays($day)->setTime(10, 0),
            'ends_at' => $week->start->addDays($day)->setTime(23, 0),
        ]);
    }

    $result = app(PitchOccupancy::class)->forPitches(collect([$pitch]), $week);
    expect($result[$pitch->id]['percent'])->toBe(100);
});

test('create session recurrence is atomic across all weeks', function (): void {
    $branch = Branch::factory()->create();
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $start = CarbonImmutable::now()->addDays(2)->setTime(16, 0);

    TrainingSession::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'coach_id' => $coach->id,
        'pitch_id' => $pitch->id,
        'starts_at' => $start->addWeeks(2),
        'ends_at' => $start->addWeeks(2)->addMinutes(90),
    ]);

    expect(fn () => app(CreateSession::class)->execute(new SessionData(
        type: SessionType::Team,
        teamId: $team->id,
        coachId: $coach->id,
        pitchId: $pitch->id,
        playerId: null,
        startsAt: $start,
        durationMinutes: 90,
        repeatWeeks: 3,
    )))->toThrow(ScheduleConflictException::class);

    expect(TrainingSession::query()->count())->toBe(1);
});
