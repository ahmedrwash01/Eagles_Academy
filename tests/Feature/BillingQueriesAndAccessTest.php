<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Billing\Enums\FreezeReason;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Queries\BillingRowsQuery;
use App\Modules\Billing\Queries\SubscriptionStats;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Facades\DB;

test('BillingRowsQuery returns accurate tabs, states, pagination, and constant query count', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $plan = SubscriptionPlan::factory()->create(['duration_months' => 1, 'price' => 800]);

    foreach (range(1, 12) as $i) {
        $p = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);
        Payment::factory()->create([
            'branch_id' => $branch->id, 'player_id' => $p->id, 'plan_id' => $plan->id,
            'purpose' => PaymentPurpose::Subscription, 'status' => $i <= 3 ? PaymentStatus::Pending : PaymentStatus::Confirmed,
            'paid_at' => now(),
        ]);
    }

    $latePlayer = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);
    Subscription::factory()->create(['player_id' => $latePlayer->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->subDays(12)]);

    $frozenPlayer = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Frozen]);
    $fSub = Subscription::factory()->create(['player_id' => $frozenPlayer->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Frozen]);
    SubscriptionFreeze::factory()->create(['subscription_id' => $fSub->id, 'player_id' => $frozenPlayer->id, 'reason' => FreezeReason::Injury]);

    DB::enableQueryLog();
    DB::flushQueryLog();
    $res = app(BillingRowsQuery::class)->fetch('all', 10);
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($res['counts']['all'])->toBe(14)
        ->and($res['counts']['needs_action'])->toBe(3)
        ->and($res['counts']['late'])->toBe(1)
        ->and($res['counts']['frozen'])->toBe(1)
        ->and($res['rows']->count())->toBe(10)
        ->and($queryCount)->toBeLessThanOrEqual(12);
});

test('SubscriptionStats, profile header freeze, branch isolation, and access control work', function (): void {
    $b1 = Branch::factory()->create();
    $b2 = Branch::factory()->create();
    $owner1 = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => true]);
    $staffNoAccess = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => false]);
    UserPageAccess::query()->create(['user_id' => $staffNoAccess->id, 'page' => PageKey::Home]);

    $p1 = Player::factory()->create(['branch_id' => $b1->id, 'status' => PlayerStatus::Active]);
    $p2 = Player::factory()->create(['branch_id' => $b2->id, 'status' => PlayerStatus::Active]);
    $plan = SubscriptionPlan::factory()->create(['duration_months' => 1, 'price' => 800]);

    $sub1 = Subscription::factory()->create([
        'player_id' => $p1->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Paid,
        'period_start' => now()->subDay(), 'period_end' => now()->addDays(20),
    ]);
    Payment::factory()->create(['branch_id' => $b1->id, 'player_id' => $p1->id, 'purpose' => PaymentPurpose::Subscription, 'amount' => 800, 'status' => PaymentStatus::Confirmed, 'paid_at' => now()]);
    Payment::factory()->create(['branch_id' => $b2->id, 'player_id' => $p2->id, 'purpose' => PaymentPurpose::Subscription, 'amount' => 999, 'status' => PaymentStatus::Confirmed, 'paid_at' => now()]);

    $this->actingAs($staffNoAccess)->get(route('subscriptions.index'))->assertForbidden();

    $this->actingAs($owner1)->get(route('subscriptions.index'))
        ->assertOk()
        ->assertSee($p1->name)
        ->assertDontSee($p2->name);

    $stats = app(SubscriptionStats::class)->fetch();
    expect($stats['paidCount'])->toBe(1)
        ->and($stats['activePlayersCount'])->toBe(1)
        ->and($stats['monthRevenue'])->toBe(800.0);

    $this->actingAs($owner1)->post(route('subscriptions.freeze', $p1), ['reason' => FreezeReason::Travel->value, 'days' => 7])->assertRedirect();
    expect($p1->fresh()->status)->toBe(PlayerStatus::Frozen)->and($sub1->fresh()->status)->toBe(SubscriptionStatus::Frozen);
});
