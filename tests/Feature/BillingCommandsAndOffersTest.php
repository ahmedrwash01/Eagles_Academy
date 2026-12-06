<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Actions\ExpirePendingPayments;
use App\Modules\Billing\Actions\GenerateRenewals;
use App\Modules\Billing\Actions\RemindLateSubscriptions;
use App\Modules\Billing\Actions\SendDueReminders;
use App\Modules\Billing\Actions\SuspendOverdueAccounts;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\SubscriptionDueSoon;
use App\Modules\Billing\Models\OfferPriceChange;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\SuspensionSource;
use App\Modules\Players\Events\PlayerSuspended;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Actions\ConfirmPrivateBooking;
use App\Modules\PrivateBookings\DTOs\SessionSlot;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Exceptions\BookingNotConfirmable;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;

test('GenerateRenewals, SuspendOverdueAccounts, ExpirePendingPayments, SendDueReminders, and RemindLateSubscriptions work idempotently', function (): void {
    Event::fake([PlayerSuspended::class, SubscriptionDueSoon::class]);
    $branch = Branch::factory()->create();
    $plan = SubscriptionPlan::factory()->create(['duration_months' => 1, 'price' => 800]);
    $guardian = Guardian::factory()->create();

    $p1 = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'status' => PlayerStatus::Active, 'activated_at' => now()->subMonths(2)]);
    $p2 = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'status' => PlayerStatus::Active, 'activated_at' => now()->subMonth()]);
    $frozen = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Frozen]);

    Subscription::factory()->create(['player_id' => $p1->id, 'plan_id' => $plan->id, 'period_end' => now()->addDays(3)->toDateString(), 'status' => SubscriptionStatus::Paid]);
    Subscription::factory()->create(['player_id' => $p2->id, 'plan_id' => $plan->id, 'period_end' => now()->addDays(3)->toDateString(), 'status' => SubscriptionStatus::Paid]);
    Subscription::factory()->create(['player_id' => $frozen->id, 'plan_id' => $plan->id, 'period_end' => now()->addDays(3)->toDateString(), 'status' => SubscriptionStatus::Frozen]);

    expect(app(GenerateRenewals::class)->execute())->toBe(2)
        ->and(app(GenerateRenewals::class)->execute())->toBe(0);

    $p2Sub = Subscription::query()->where('player_id', $p2->id)->where('status', SubscriptionStatus::Unpaid)->firstOrFail();
    expect((float) $p2Sub->discount_amount)->toBe(80.0);

    $overduePlayer = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);
    Subscription::factory()->create(['player_id' => $overduePlayer->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->subDays(20)->toDateString()]);
    expect(app(SuspendOverdueAccounts::class)->execute())->toBe(1)
        ->and($overduePlayer->fresh()->suspension_source)->toBe(SuspensionSource::Billing);
    Event::assertDispatched(PlayerSuspended::class);

    $expPay = Payment::factory()->create(['branch_id' => $branch->id, 'status' => PaymentStatus::AwaitingProof, 'expires_at' => now()->subHour()]);
    expect(app(ExpirePendingPayments::class)->execute())->toBe(1)->and($expPay->fresh()->status)->toBe(PaymentStatus::Expired);

    Subscription::factory()->create(['player_id' => $p1->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->addDays(3)->toDateString()]);
    Subscription::factory()->create(['player_id' => $p1->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->toDateString()]);
    expect(app(SendDueReminders::class)->execute())->toBe(['before' => 1, 'dueDay' => 1])
        ->and(app(SendDueReminders::class)->execute())->toBe(['before' => 0, 'dueDay' => 0]);

    $lateRes = app(RemindLateSubscriptions::class)->execute();
    expect($lateRes['queued'])->toBeGreaterThanOrEqual(1);
    expect(app(RemindLateSubscriptions::class)->execute()['skipped'])->toBeGreaterThanOrEqual(1);
});

test('UpdateOfferPrices, UpdateBillingRules validation, and ConfirmPrivateBooking payment check work', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $monthly = SubscriptionPlan::factory()->create(['duration_months' => 1, 'price' => 800]);
    $quarterly = SubscriptionPlan::factory()->create(['duration_months' => 3, 'price' => 2250]);
    $pkg = PrivatePackage::factory()->create(['location' => PrivateLocation::Outside, 'sessions_count' => 1, 'price' => 400]);
    $unpaidSub = Subscription::factory()->create(['plan_id' => $monthly->id, 'amount' => '800.00', 'status' => SubscriptionStatus::Unpaid]);

    $this->actingAs($owner)->put(route('offers.update'), [
        'plans' => [$monthly->id => ['price' => 900], $quarterly->id => ['price' => 2800]],
        'packages' => [$pkg->id => ['price' => 450]],
        'features_ar' => 'ar', 'features_en' => 'en',
    ])->assertSessionHasErrors('plans');

    $this->actingAs($owner)->put(route('offers.update'), [
        'plans' => [$monthly->id => ['price' => 900], $quarterly->id => ['price' => 2500]],
        'packages' => [$pkg->id => ['price' => 450]],
        'academy_active' => '1', 'in_pitch_active' => '1', 'outside_active' => '0',
        'features_ar' => 'ميزة جديدة', 'features_en' => 'New feature',
    ])->assertRedirect();

    expect((string) $unpaidSub->fresh()->amount)->toBe('800.00')
        ->and($pkg->fresh()->is_active)->toBeFalse()
        ->and(OfferPriceChange::query()->count())->toBe(3);

    $this->actingAs($owner)->put(route('billing-rules.update'), [
        'subscription_due_mode' => 'fixed_day', 'subscription_due_day' => 29,
        'grace_days' => 10, 'auto_suspend_days' => 5,
    ])->assertSessionHasErrors(['subscription_due_day', 'auto_suspend_days']);

    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $pendingPay = Payment::factory()->create(['branch_id' => $branch->id, 'status' => PaymentStatus::Pending]);
    $booking = PrivateBooking::factory()->create([
        'branch_id' => $branch->id, 'package_id' => $pkg->id, 'location' => PrivateLocation::Outside,
        'sessions_total' => 1, 'payment_id' => $pendingPay->id,
    ]);
    $slot = CarbonImmutable::now()->addDays(2)->setTime(17, 0);
    expect(fn () => app(ConfirmPrivateBooking::class)->execute($booking, $coach, [new SessionSlot($slot, $slot->addHour())], $owner->id))
        ->toThrow(BookingNotConfirmable::class);
});
