<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Queries\PlayerCounts;
use Illuminate\Support\Facades\DB;

test('status pills return accurate counts and filtered rows excluding rejected', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);

    $activeLate = Player::factory()->create(['branch_id' => $branch->id, 'name' => 'Late Kid', 'status' => PlayerStatus::Active]);
    Subscription::factory()->create(['player_id' => $activeLate->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->subDays(12)->toDateString()]);

    $kitPending = Player::factory()->create(['branch_id' => $branch->id, 'name' => 'Kit Kid', 'status' => PlayerStatus::Active]);
    KitDelivery::factory()->create(['player_id' => $kitPending->id, 'item' => KitItem::Jacket, 'delivered_at' => null]);

    Player::factory()->pending()->create(['branch_id' => $branch->id, 'name' => 'Pending Kid']);
    Player::factory()->create(['branch_id' => $branch->id, 'name' => 'Rejected Kid', 'status' => PlayerStatus::Rejected]);

    $counts = app(PlayerCounts::class)->summary();
    expect($counts['all'])->toBe(3)
        ->and($counts['active'])->toBe(2)
        ->and($counts['pending'])->toBe(1)
        ->and($counts['late'])->toBe(1)
        ->and($counts['kit_pending'])->toBe(1);

    $this->actingAs($owner)->get(route('players.index', ['status' => 'all']))
        ->assertOk()->assertSee('Late Kid')->assertSee('Kit Kid')->assertSee('Pending Kid')->assertDontSee('Rejected Kid');
    $this->actingAs($owner)->get(route('players.index', ['status' => 'pending']))
        ->assertOk()->assertSee('Pending Kid')->assertDontSee('Late Kid');
    $this->actingAs($owner)->get(route('players.index', ['status' => 'late']))
        ->assertOk()->assertSee('Late Kid')->assertDontSee('Pending Kid');
    $this->actingAs($owner)->get(route('players.index', ['status' => 'kit_pending']))
        ->assertOk()->assertSee('Kit Kid')->assertDontSee('Pending Kid');
});

test('search, secondary filters, sorting, and pagination work together', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coachA = Coach::factory()->create(['name' => 'Coach Alpha']);
    $coachB = Coach::factory()->create(['name' => 'Coach Beta']);
    $teamA = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coachA->id]);
    $teamB = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coachB->id]);

    $g1 = Guardian::factory()->create(['name' => 'Tarek Hassan', 'phone' => '01099887766']);
    $p1 = Player::factory()->create([
        'branch_id' => $branch->id,
        'guardian_id' => $g1->id,
        'team_id' => $teamA->id,
        'name' => 'Ziad Tarek',
        'jersey_number' => 10,
        'birth_date' => now()->subYears(11)->toDateString(),
    ]);
    KitDelivery::factory()->create(['player_id' => $p1->id, 'item' => KitItem::Training, 'delivered_at' => now()]);

    $p2 = Player::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $teamB->id,
        'name' => 'Adam Samir',
        'jersey_number' => 7,
        'birth_date' => now()->subYears(14)->toDateString(),
    ]);
    KitDelivery::factory()->create(['player_id' => $p2->id, 'item' => KitItem::Training, 'delivered_at' => null]);

    $this->actingAs($owner)->get(route('players.index', ['search' => '٠١٠٩٩٨٨٧٧٦٦']))->assertOk()->assertSee('Ziad Tarek')->assertDontSee('Adam Samir');
    $this->actingAs($owner)->get(route('players.index', ['search' => '10']))->assertOk()->assertSee('Ziad Tarek')->assertDontSee('Adam Samir');
    $this->actingAs($owner)->get(route('players.index', ['age' => 14]))->assertOk()->assertSee('Adam Samir')->assertDontSee('Ziad Tarek');
    $this->actingAs($owner)->get(route('players.index', ['team_id' => $teamA->id]))->assertOk()->assertSee('Ziad Tarek')->assertDontSee('Adam Samir');
    $this->actingAs($owner)->get(route('players.index', ['coach_id' => $coachB->id]))->assertOk()->assertSee('Adam Samir')->assertDontSee('Ziad Tarek');
    $this->actingAs($owner)->get(route('players.index', ['kit' => 'received']))->assertOk()->assertSee('Ziad Tarek')->assertDontSee('Adam Samir');
    $this->actingAs($owner)->get(route('players.index', ['sort' => 'name', 'direction' => 'asc']))->assertOk()->assertSeeInOrder(['Adam Samir', 'Ziad Tarek']);

    Player::factory()->count(11)->create(['branch_id' => $branch->id, 'team_id' => $teamA->id]);
    $page2 = $this->actingAs($owner)->get(route('players.index', ['team_id' => $teamA->id, 'page' => 2]));
    $page2->assertOk()->assertSee('team_id='.$teamA->id);
});

test('players index keeps constant query count regardless of row count and exports xlsx', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $team = Team::factory()->create(['branch_id' => $branch->id]);

    Player::factory()->count(3)->create(['branch_id' => $branch->id, 'team_id' => $team->id]);
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->actingAs($owner)->get(route('players.index'))->assertOk();
    $smallCount = count(DB::getQueryLog());

    Player::factory()->count(7)->create(['branch_id' => $branch->id, 'team_id' => $team->id]);
    DB::flushQueryLog();
    $this->actingAs($owner)->get(route('players.index'))->assertOk();
    $largerCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($largerCount)->toBeLessThanOrEqual($smallCount);

    $export = $this->actingAs($owner)->get(route('players.export', ['status' => 'active']));
    $export->assertOk();
    expect($export->headers->get('content-disposition'))->toContain('players-'.now()->format('Y-m-d').'.xlsx');
});
