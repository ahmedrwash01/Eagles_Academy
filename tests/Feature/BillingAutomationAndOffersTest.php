<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Actions\ExpirePendingPayments;
use App\Modules\Billing\Actions\GenerateRenewals;
use App\Modules\Billing\Actions\RemindLateSubscriptions;
use App\Modules\Billing\Actions\SendDueReminders;
use App\Modules\Billing\Actions\SuspendOverdueAccounts;
use App\Modules\Billing\Enums\PaymentMethod;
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

test('GenerateRenewals is idempotent, applies sibling discount, and skips frozen or suspended players', function (): void {
    $branch = Branch::factory()->create();
    $guardian = Guardian::factory()->create();
    $plan = SubscriptionPlan::factory()->create(['duration_months' => 1, 'price' => 800]);

    $p1 = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'status' => PlayerStatus::Active, 'activated_at' => now()->subMonths(2)]);
    $p2 = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'status' => PlayerStatus::Active, 'activated_at' => now()->subMonth()]);
    $frozen = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Frozen]);

    foreach ([$p1, $p2, $frozen] as $pl) {
        Subscription::factory()->create([
            'player_id' => $pl->id, 'plan_id' => $plan->id,
            'period_start' => now()->subDays(25), 'period_end' => now()->addDays(2), 'status' => SubscriptionStatus::Paid,
        ]);
    }

    expect(app(GenerateRenewals::class)->execute())->toBe(2)
        ->and(app(GenerateRenewals::class)->execute())->toBe(0);

    $p2Renewal = Subscription::query()->where('player_id', $p2->id)->where('status', SubscriptionStatus::Unpaid)->firstOrFail();
    expect((float) $p2Renewal->discount_amount)->toBe(80.0)
        ->and((float) $p2Renewal->amount)->toBe(720.0)
        ->and(Subscription::query()->where('player_id', $frozen->id)->count())->toBe(1);
});

test('SuspendOverdueAccounts, ExpirePendingPayments, SendDueReminders, and RemindLateSubscriptions work as specified', function (): void {
    Event::fake([PlayerSuspended::class, SubscriptionDueSoon::class]);
    $branch = Branch::factory()->create();
    $active = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);
    $frozen = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Frozen]);

    Subscription::factory()->create(['player_id' => $active->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->subDays(20)]);
    Subscription::factory()->create(['player_id' => $frozen->id, 'status' => SubscriptionStatus::Frozen, 'due_on' => now()->subDays(20)]);

    expect(app(SuspendOverdueAccounts::class)->execute())->toBe(1);
    expect($active->fresh()->status)->toBe(PlayerStatus::Suspended)
        ->and($active->fresh()->suspension_source)->toBe(SuspensionSource::Billing)
        ->and($frozen->fresh()->status)->toBe(PlayerStatus::Frozen);
    Event::assertDispatched(PlayerSuspended::class, 1);

    $expPay = Payment::factory()->create(['branch_id' => $branch->id, 'status' => PaymentStatus::AwaitingProof, 'expires_at' => now()->subHour()]);
    expect(app(ExpirePendingPayments::class)->execute())->toBe(1)
        ->and($expPay->fresh()->status)->toBe(PaymentStatus::Expired);

    $dueBefore = Subscription::factory()->create(['player_id' => $active->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->addDays(3)->toDateString()]);
    $dueToday = Subscription::factory()->create(['player_id' => $active->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->toDateString()]);
    expect(app(SendDueReminders::class)->execute())->toBe(['before' => 1, 'dueDay' => 1])
        ->and(app(SendDueReminders::class)->execute())->toBe(['before' => 0, 'dueDay' => 0]);
    Event::assertDispatchedTimes(SubscriptionDueSoon::class, 2);

    $dueToday->update(['due_on' => now()->subDays(10)->toDateString(), 'last_reminded_at' => now()->subHours(2)]);
    $counts = app(RemindLateSubscriptions::class)->execute();
    expect($counts['queued'])->toBe(1)->and($counts['skipped'])->toBe(1);
    expect($dueBefore->id)->toBeInt();
});

test('UpdateOfferPrices, UpdateBillingRules validation, and ConfirmPrivateBooking payment check work', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $monthly = SubscriptionPlan::factory()->create(['duration_months' => 1, 'price' => 800]);
    $quarterly = SubscriptionPlan::factory()->create(['duration_months' => 3, 'price' => 2100]);
    $pkg = PrivatePackage::factory()->create(['location' => PrivateLocation::Outside, 'sessions_count' => 1, 'price' => 500]);
    $player = Player::factory()->create(['branch_id' => $branch->id]);
    $unpaidSub = Subscription::factory()->create(['player_id' => $player->id, 'plan_id' => $monthly->id, 'amount' => '800.00', 'status' => SubscriptionStatus::Unpaid]);

    $this->actingAs($owner)->put(route('offers.update'), [
        'plans' => [$monthly->id => ['price' => 900], $quarterly->id => ['price' => 2800]],
        'packages' => [$pkg->id => ['price' => 550]],
        'features_ar' => 'مزايا',
        'features_en' => 'Features',
    ])->assertSessionHasErrors('plans');

    $this->actingAs($owner)->put(route('offers.update'), [
        'plans' => [$monthly->id => ['price' => 900], $quarterly->id => ['price' => 2400]],
        'packages' => [$pkg->id => ['price' => 550]],
        'academy_active' => '1',
        'features_ar' => 'مزايا',
        'features_en' => 'Features',
    ])->assertRedirect();

    expect(OfferPriceChange::query()->count())->toBe(3)
        ->and((float) $unpaidSub->fresh()->amount)->toBe(800.0)
        ->and($pkg->fresh()->is_active)->toBeFalse();

    $this->actingAs($owner)->put(route('billing-rules.update'), [
        'subscription_due_mode' => 'fixed_day',
        'subscription_due_day' => 29,
        'grace_days' => 10,
        'auto_suspend_days' => 5,
        'sibling_discount_percent' => 10,
        'freeze_max_days' => 30,
        'freezes_per_season' => 1,
        'reminder_days_before' => 3,
    ])->assertSessionHasErrors(['subscription_due_day', 'auto_suspend_days']);

    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $pendingPay = Payment::factory()->create(['branch_id' => $branch->id, 'player_id' => $player->id, 'method' => PaymentMethod::Cash, 'status' => PaymentStatus::Pending]);
    $booking = PrivateBooking::factory()->create(['branch_id' => $branch->id, 'player_id' => $player->id, 'package_id' => $pkg->id, 'location' => PrivateLocation::Outside, 'sessions_total' => 1, 'payment_id' => $pendingPay->id]);
    $slot = CarbonImmutable::now()->addDays(2)->setTime(17, 0);
    expect(fn () => app(ConfirmPrivateBooking::class)->execute($booking, $coach, [new SessionSlot($slot, $slot->addHour())], $owner->id))
        ->toThrow(BookingNotConfirmable::class);
});
