<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Billing\Enums\FreezeReason;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\OfferPriceChange;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionFreeze;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Queries\BillingRowsQuery;
use App\Modules\Billing\Queries\SubscriptionStats;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use Illuminate\Support\Facades\DB;

test('BillingRowsQuery, SubscriptionStats, branch isolation, and access control work with constant queries', function (): void {
    $b1 = Branch::factory()->create();
    $b2 = Branch::factory()->create();
    $owner1 = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => true]);
    $staffNoAccess = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => false]);
    UserPageAccess::query()->create(['user_id' => $staffNoAccess->id, 'page' => PageKey::Home]);

    $plan = SubscriptionPlan::factory()->create(['price' => 800]);
    $p1 = Player::factory()->create(['branch_id' => $b1->id, 'status' => PlayerStatus::Active]);
    $p2 = Player::factory()->create(['branch_id' => $b2->id, 'status' => PlayerStatus::Active]);

    Subscription::factory()->create(['player_id' => $p1->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Paid, 'period_start' => now()->subDay(), 'period_end' => now()->addDays(20)]);
    Subscription::factory()->create(['player_id' => $p1->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->subDays(10)]);
    Payment::withoutBranchScope()->create(['branch_id' => $b1->id, 'player_id' => $p1->id, 'plan_id' => $plan->id, 'purpose' => PaymentPurpose::Subscription, 'amount' => 800, 'method' => PaymentMethod::Cash, 'status' => PaymentStatus::Pending, 'source' => PaymentSource::App]);
    Payment::withoutBranchScope()->create(['branch_id' => $b2->id, 'player_id' => $p2->id, 'plan_id' => $plan->id, 'purpose' => PaymentPurpose::Subscription, 'amount' => 800, 'method' => PaymentMethod::Cash, 'status' => PaymentStatus::Pending, 'source' => PaymentSource::App]);

    $this->actingAs($staffNoAccess)->get(route('subscriptions.index'))->assertForbidden();

    $this->actingAs($owner1)->get(route('subscriptions.index'))
        ->assertOk()
        ->assertSee($p1->name)
        ->assertDontSee($p2->name);

    DB::enableQueryLog();
    DB::flushQueryLog();
    $res = app(BillingRowsQuery::class)->fetch('all', 10);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($res['counts']['all'])->toBe(2)
        ->and($res['counts']['needs_action'])->toBe(1)
        ->and($res['counts']['late'])->toBe(1)
        ->and($queries)->toBeLessThanOrEqual(25);

    $stats = app(SubscriptionStats::class)->fetch();
    expect($stats['paidCount'])->toBe(1)->and($stats['lateCount'])->toBe(1)->and($stats['awaitingCount'])->toBe(1);
});

test('UpdateOfferPrices writes audit rows without changing unpaid snapshots, UpdateBillingRules validates, and profile freeze works', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $monthly = SubscriptionPlan::factory()->create(['duration_months' => 1, 'price' => 800]);
    $quarterly = SubscriptionPlan::factory()->create(['duration_months' => 3, 'price' => 2100]);
    $pkg = PrivatePackage::factory()->create(['price' => 500]);

    $player = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);
    $unpaid = Subscription::factory()->create(['player_id' => $player->id, 'plan_id' => $monthly->id, 'status' => SubscriptionStatus::Unpaid, 'amount' => '800.00']);

    $this->actingAs($owner)->put(route('offers.update'), [
        'plans' => [$monthly->id => ['price' => 900], $quarterly->id => ['price' => 2700]],
        'packages' => [$pkg->id => ['price' => 550]],
        'features_ar' => 'ar', 'features_en' => 'en',
    ])->assertSessionHasErrors('plans');

    $this->actingAs($owner)->put(route('offers.update'), [
        'plans' => [$monthly->id => ['price' => 900], $quarterly->id => ['price' => 2400]],
        'packages' => [$pkg->id => ['price' => 550]],
        'academy_active' => '1', 'in_pitch_active' => '1', 'outside_active' => '1',
        'features_ar' => 'مزايا', 'features_en' => 'Features',
    ])->assertRedirect();

    expect($unpaid->fresh()->amount)->toBe('800.00')
        ->and(OfferPriceChange::query()->count())->toBe(3);

    $this->actingAs($owner)->put(route('billing-rules.update'), [
        'subscription_due_mode' => 'fixed_day', 'subscription_due_day' => 15,
        'grace_days' => 10, 'auto_suspend_days' => 5,
        'sibling_discount_percent' => 10, 'freeze_max_days' => 30, 'freezes_per_season' => 1, 'reminder_days_before' => 3,
    ])->assertSessionHasErrors('auto_suspend_days');

    $this->actingAs($owner)->post(route('subscriptions.freeze', $player), [
        'reason' => FreezeReason::Injury->value, 'days' => 10,
    ])->assertRedirect();
    expect($player->fresh()->status)->toBe(PlayerStatus::Frozen);

    $freeze = SubscriptionFreeze::query()->where('player_id', $player->id)->firstOrFail();
    $this->actingAs($owner)->delete(route('subscriptions.unfreeze', $freeze))->assertRedirect();
    expect($player->fresh()->status)->toBe(PlayerStatus::Active);
});
