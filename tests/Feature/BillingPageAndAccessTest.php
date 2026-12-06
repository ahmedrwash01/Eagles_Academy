<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Billing\Enums\PaymentMethod;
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

test('BillingRowsQuery returns all tabs with constant query count and SubscriptionStats computes metrics', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $plan = SubscriptionPlan::factory()->create(['price' => 800]);

    $pActive = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);
    $pPending = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending]);
    $pFrozen = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Frozen]);

    $paidPay = Payment::factory()->create([
        'branch_id' => $branch->id, 'player_id' => $pActive->id, 'plan_id' => $plan->id,
        'purpose' => PaymentPurpose::Subscription, 'amount' => '800.00', 'status' => PaymentStatus::Confirmed, 'paid_at' => now(),
    ]);
    Subscription::factory()->create([
        'player_id' => $pActive->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Paid,
        'period_start' => now()->subDays(5), 'period_end' => now()->addDays(20), 'payment_id' => $paidPay->id,
    ]);
    Payment::factory()->create([
        'branch_id' => $branch->id, 'player_id' => $pPending->id, 'plan_id' => $plan->id,
        'purpose' => PaymentPurpose::Registration, 'method' => PaymentMethod::Cash, 'status' => PaymentStatus::Pending,
    ]);
    Subscription::factory()->create([
        'player_id' => $pActive->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->subDays(10),
    ]);
    $fSub = Subscription::factory()->create(['player_id' => $pFrozen->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Frozen]);
    SubscriptionFreeze::factory()->create(['subscription_id' => $fSub->id, 'player_id' => $pFrozen->id]);

    $stats = app(SubscriptionStats::class)->fetch();
    expect($stats['paidCount'])->toBe(1)->and($stats['lateCount'])->toBe(1)
        ->and($stats['awaitingCount'])->toBe(1)->and($stats['frozenCount'])->toBe(1);

    DB::enableQueryLog();
    DB::flushQueryLog();
    $res = app(BillingRowsQuery::class)->fetch('all', 10);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($res['counts']['needs_action'])->toBe(1)->and($res['counts']['late'])->toBe(1)
        ->and($res['counts']['frozen'])->toBe(1)->and($queries)->toBeLessThanOrEqual(25);
});

test('subscriptions page enforces access control, branch isolation, and profile freeze action', function (): void {
    $b1 = Branch::factory()->create();
    $b2 = Branch::factory()->create();
    $owner1 = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => true]);
    $staffNoSub = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => false]);
    UserPageAccess::query()->create(['user_id' => $staffNoSub->id, 'page' => PageKey::Home]);

    $p1 = Player::factory()->create(['branch_id' => $b1->id, 'status' => PlayerStatus::Active]);
    $p2 = Player::factory()->create(['branch_id' => $b2->id, 'status' => PlayerStatus::Active]);
    $plan = SubscriptionPlan::factory()->create();
    Subscription::factory()->create(['player_id' => $p1->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Paid]);
    Payment::factory()->create(['branch_id' => $b1->id, 'player_id' => $p1->id, 'plan_id' => $plan->id, 'status' => PaymentStatus::Confirmed]);
    Payment::factory()->create(['branch_id' => $b2->id, 'player_id' => $p2->id, 'plan_id' => $plan->id, 'status' => PaymentStatus::Confirmed]);

    $this->actingAs($staffNoSub)->get(route('subscriptions.index'))->assertForbidden();

    $this->actingAs($owner1)->get(route('subscriptions.index'))
        ->assertOk()->assertSee($p1->name)->assertDontSee($p2->name);

    $this->actingAs($owner1)->post(route('subscriptions.freeze', $p1), ['reason' => 'injury', 'days' => 7])->assertRedirect();
    expect($p1->fresh()->status)->toBe(PlayerStatus::Frozen);
});
