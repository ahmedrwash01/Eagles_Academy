<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionDisplay;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Queries\PlayerBillingStates;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\DTOs\PlayerFilters;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Queries\TeamTrainingDays;
use App\Modules\Players\Support\PlayerAge;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('player age calculates years and exact birth date range', function (): void {
    $today = CarbonImmutable::parse('2026-11-29');

    expect(PlayerAge::years(CarbonImmutable::parse('2015-11-29'), $today))->toBe(11)
        ->and(PlayerAge::years(CarbonImmutable::parse('2015-11-30'), $today))->toBe(10);

    [$from, $to] = PlayerAge::birthDateRangeForAge(11, $today);
    expect($from)->toBe('2014-11-30')
        ->and($to)->toBe('2015-11-29');
});

test('arabic age pluralisation formats singular, dual, few, and many', function (): void {
    app()->setLocale('ar');

    expect(PlayerAge::label(1))->toBe('سنة واحدة')
        ->and(PlayerAge::label(2))->toBe('سنتان')
        ->and(PlayerAge::label(5))->toBe('5 سنوات')
        ->and(PlayerAge::label(11))->toBe('11 سنة');
});

test('player filters normalise invalid inputs to safe defaults', function (): void {
    $filters = PlayerFilters::fromArray([
        'status' => 'bogus',
        'kit' => 'invalid',
        'sort' => 'hacked',
        'direction' => 'sideways',
        'search' => '  omar  ',
        'age' => '11',
    ]);

    expect($filters->status)->toBe('all')
        ->and($filters->kit)->toBe('all')
        ->and($filters->sort)->toBe('default')
        ->and($filters->direction)->toBe('desc')
        ->and($filters->search)->toBe('omar')
        ->and($filters->age)->toBe(11)
        ->and($filters->hasActiveSecondaryFilters())->toBeTrue();
});

test('team training days groups upcoming team sessions and excludes non-team types', function (): void {
    $branch = Branch::factory()->create();
    $coach = Coach::factory()->create();
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);

    TrainingSession::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'coach_id' => $coach->id,
        'pitch_id' => $pitch->id,
        'type' => SessionType::Team,
        'starts_at' => now()->addDays(1)->setTime(17, 0),
        'ends_at' => now()->addDays(1)->setTime(18, 30),
    ]);
    TrainingSession::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'coach_id' => $coach->id,
        'pitch_id' => $pitch->id,
        'type' => SessionType::Private,
        'starts_at' => now()->addDays(2)->setTime(19, 0),
        'ends_at' => now()->addDays(2)->setTime(20, 0),
    ]);

    $grouped = app(TeamTrainingDays::class)->forTeams([$team->id]);

    expect($grouped[$team->id]['days'])->toHaveCount(1)
        ->and($grouped[$team->id]['time'])->toBe('17:00')
        ->and(TeamTrainingDays::format(null))->toBe(__('players::messages.training_not_set'));
});

test('subscription display mapping resolves paid, late, not paid, cash pending, frozen, and none', function (): void {
    $branch = Branch::factory()->create();
    $players = Player::factory()->count(6)->create(['branch_id' => $branch->id]);

    Subscription::factory()->create(['player_id' => $players[0]->id, 'status' => SubscriptionStatus::Paid, 'due_on' => now()->toDateString()]);
    Subscription::factory()->create(['player_id' => $players[1]->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->subDays(12)->toDateString()]);
    Subscription::factory()->create(['player_id' => $players[2]->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->addDays(5)->toDateString()]);
    Payment::factory()->create(['branch_id' => $branch->id, 'player_id' => $players[3]->id, 'purpose' => PaymentPurpose::Subscription, 'method' => PaymentMethod::Cash, 'status' => PaymentStatus::Pending, 'paid_at' => null]);
    Subscription::factory()->create(['player_id' => $players[4]->id, 'status' => SubscriptionStatus::Frozen, 'due_on' => now()->toDateString()]);

    $states = app(PlayerBillingStates::class)->forPlayers($players->pluck('id')->all());

    expect($states[$players[0]->id]['state'])->toBe(SubscriptionDisplay::Paid)
        ->and($states[$players[1]->id]['state'])->toBe(SubscriptionDisplay::Late)
        ->and($states[$players[2]->id]['state'])->toBe(SubscriptionDisplay::NotPaid)
        ->and($states[$players[3]->id]['state'])->toBe(SubscriptionDisplay::CashPending)
        ->and($states[$players[4]->id]['state'])->toBe(SubscriptionDisplay::Frozen)
        ->and($states[$players[5]->id]['state'])->toBe(SubscriptionDisplay::None);
});
