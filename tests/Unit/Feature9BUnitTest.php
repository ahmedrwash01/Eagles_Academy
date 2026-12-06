<?php

declare(strict_types=1);

use App\Modules\Tournaments\Models\CompetitionStanding;
use App\Modules\Tournaments\Support\StandingsRanking;
use App\Modules\Training\Actions\RecordFixtureResult;
use App\Modules\Training\Models\Fixture;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Support\TripState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('derives every trip state and boundary accurately', function (): void {
    $base = [
        'status' => TripStatus::Published,
        'starts_on' => today()->addDays(5),
        'registration_opens_at' => now()->subDay(),
        'payment_due_on' => today()->addDays(2),
        'seats_total' => 10,
    ];

    expect(TripState::derive(new Trip([...$base, 'status' => TripStatus::Draft]), 0))->toBe(TripState::DRAFT);
    expect(TripState::derive(new Trip([...$base, 'status' => TripStatus::Cancelled]), 0))->toBe(TripState::CANCELLED);
    expect(TripState::derive(new Trip([...$base, 'starts_on' => today()->subDay()]), 0))->toBe(TripState::COMPLETED);
    expect(TripState::derive(new Trip([...$base, 'starts_on' => today(), 'payment_due_on' => today()]), 0))->toBe(TripState::OPEN);
    expect(TripState::derive(new Trip([...$base, 'registration_opens_at' => now()->addHour()]), 0))->toBe(TripState::OPENS_LATER);
    expect(TripState::derive(new Trip([...$base, 'payment_due_on' => today()->subDay()]), 0))->toBe(TripState::CLOSED);
    expect(TripState::derive(new Trip($base), 10))->toBe(TripState::FULL);
    expect(TripState::derive(new Trip($base), 9))->toBe(TripState::OPEN);
});

it('sorts standings by points goal difference goals for and team name', function (): void {
    $rows = collect([
        new CompetitionStanding(['team_name' => 'Zeta', 'points' => 10, 'goals_for' => 8, 'goals_against' => 4]),
        new CompetitionStanding(['team_name' => 'Alpha', 'points' => 10, 'goals_for' => 8, 'goals_against' => 4]),
        new CompetitionStanding(['team_name' => 'Beta', 'points' => 10, 'goals_for' => 10, 'goals_against' => 6]),
        new CompetitionStanding(['team_name' => 'Top', 'points' => 12, 'goals_for' => 5, 'goals_against' => 1]),
    ]);

    $sorted = StandingsRanking::sort($rows)->pluck('team_name')->all();

    expect($sorted)->toBe(['Top', 'Beta', 'Alpha', 'Zeta']);
});

it('enforces fixture result recording rules', function (): void {
    $action = new RecordFixtureResult;
    $cancelled = Fixture::factory()->create(['kickoff_at' => now()->subDay(), 'cancelled_at' => now()]);
    $future = Fixture::factory()->create(['kickoff_at' => now()->addDay()]);
    $past = Fixture::factory()->create(['kickoff_at' => now()->subDay()]);

    expect(fn () => $action->handle($cancelled, 1, 0))->toThrow(DomainException::class);
    expect(fn () => $action->handle($future, 1, 0))->toThrow(DomainException::class);
    expect(fn () => $action->handle($past, 100, 0))->toThrow(DomainException::class);

    $action->handle($past, 2, 1);
    expect($past->fresh()->our_score)->toBe(2);
    expect($past->fresh()->result_recorded_at)->not->toBeNull();

    $action->handle($past, null, null);
    expect($past->fresh()->result_recorded_at)->toBeNull();
});
