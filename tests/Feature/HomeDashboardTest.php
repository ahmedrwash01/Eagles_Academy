<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Queries\MonthlyTotals;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Shared\Services\SidebarBuilder;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;

test('owner sees every widget on home and sidebar badges match counts', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);

    $pendingPlayer = Player::factory()->pending()->create(['branch_id' => $branch->id, 'team_id' => $team->id]);
    Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);
    Subscription::factory()->create([
        'player_id' => $pendingPlayer->id,
        'due_on' => now()->subDays(12)->toDateString(),
        'status' => SubscriptionStatus::Unpaid,
    ]);
    Payment::factory()->create(['branch_id' => $branch->id, 'amount' => '1500.00', 'status' => PaymentStatus::Confirmed, 'paid_at' => now()]);
    Expense::factory()->create(['branch_id' => $branch->id, 'amount' => '500.00', 'spent_on' => now()->toDateString(), 'recorded_by' => $owner->id]);
    TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id]);
    Fixture::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'pitch_id' => $pitch->id, 'lineup_updated_by' => $owner->id]);
    Complaint::factory()->create(['branch_id' => $branch->id, 'status' => ComplaintStatus::New]);

    $response = $this->actingAs($owner)->get(route('dashboard.home'));
    $response->assertOk()
        ->assertSee(__('dashboard::messages.stats.active_players'))
        ->assertSee(__('dashboard::messages.stats.month_revenue'))
        ->assertSee(__('dashboard::messages.chart.title'))
        ->assertSee(__('dashboard::messages.sessions.title'))
        ->assertSee(__('dashboard::messages.pending.title'))
        ->assertSee(__('dashboard::messages.late.title'))
        ->assertSee(__('dashboard::messages.alerts.kits_title'))
        ->assertSee(__('dashboard::messages.alerts.fixture_title'))
        ->assertSee(__('dashboard::messages.alerts.complaints_title'));

    $groups = app(SidebarBuilder::class)->build($owner);
    $badges = collect($groups)->flatMap(fn (array $g): array => $g['items'])->keyBy(fn (array $i): string => $i['page']->value);

    expect($badges[PageKey::Players->value]['badge'])->toBe(1)
        ->and($badges[PageKey::Subscriptions->value]['badge'])->toBe(1)
        ->and($badges[PageKey::Content->value]['badge'])->toBe(1)
        ->and($badges[PageKey::Finance->value]['badge'])->toBeNull();
});

test('restricted user sees only permitted widgets and empty state when none match', function (): void {
    $branch = Branch::factory()->create();
    $staff = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => false]);
    UserPageAccess::query()->create(['user_id' => $staff->id, 'page' => PageKey::Home]);

    $this->actingAs($staff)->get(route('dashboard.home'))
        ->assertOk()
        ->assertSee(__('dashboard::messages.home.empty_title'))
        ->assertDontSee(__('dashboard::messages.stats.active_players'))
        ->assertDontSee(__('dashboard::messages.stats.month_revenue'));

    UserPageAccess::query()->create(['user_id' => $staff->id, 'page' => PageKey::Players]);

    $this->actingAs($staff)->get(route('dashboard.home'))
        ->assertOk()
        ->assertSee(__('dashboard::messages.stats.active_players'))
        ->assertSee(__('dashboard::messages.pending.title'))
        ->assertDontSee(__('dashboard::messages.stats.month_revenue'))
        ->assertDontSee(__('dashboard::messages.late.title'));
});

test('monthly totals fills missing months with zero and branch scope isolates data', function (): void {
    $branchA = Branch::factory()->create(['name_en' => 'Branch A']);
    $branchB = Branch::factory()->create(['name_en' => 'Branch B']);

    Player::factory()->create(['branch_id' => $branchA->id, 'name' => 'Player Alpha']);
    Player::factory()->create(['branch_id' => $branchB->id, 'name' => 'Player Beta']);

    Payment::factory()->create([
        'branch_id' => $branchA->id,
        'amount' => '2000.00',
        'status' => PaymentStatus::Confirmed,
        'paid_at' => now(),
    ]);
    Payment::factory()->create([
        'branch_id' => $branchB->id,
        'amount' => '9999.00',
        'status' => PaymentStatus::Confirmed,
        'paid_at' => now(),
    ]);

    $scopedPlayers = Player::query()->pluck('name')->all();
    $allPlayers = Player::withoutBranchScope()->pluck('name')->all();

    expect($scopedPlayers)->toBe(['Player Alpha'])
        ->and($allPlayers)->toHaveCount(2);

    $series = app(MonthlyTotals::class)->lastMonths(6);
    expect($series)->toHaveCount(6)
        ->and($series[0]['revenue'])->toBe(0.0)
        ->and($series[5]['revenue'])->toBe(2000.0);
});
