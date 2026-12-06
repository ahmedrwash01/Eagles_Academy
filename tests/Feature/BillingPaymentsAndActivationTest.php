<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Actions\ConfirmPayment;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Enums\PaymentAccountType;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\PaymentConfirmed;
use App\Modules\Billing\Exceptions\PaymentNotConfirmable;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\SuspensionSource;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Actions\ConfirmPrivateBooking;
use App\Modules\PrivateBookings\DTOs\SessionSlot;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Exceptions\BookingNotConfirmable;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;

test('RecordPayment sets proof window expiry, ConfirmPayment handles registration and activation', function (): void {
    Event::fake([PaymentConfirmed::class]);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $plan = SubscriptionPlan::factory()->create(['duration_months' => 1, 'price' => 800]);
    $record = app(RecordPayment::class);
    $confirm = app(ConfirmPayment::class);
    $bank = PaymentAccount::factory()->create(['type' => PaymentAccountType::BankTransfer, 'created_by' => $owner->id]);
    $instapayAcc = PaymentAccount::factory()->create(['type' => PaymentAccountType::Instapay, 'created_by' => $owner->id]);

    $pPending = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending, 'health_certificate_path' => 'cert.pdf']);
    $transfer = $record->execute(PaymentPurpose::Registration, '800.00', PaymentMethod::BankTransfer, PaymentSource::App, $pPending, $plan, $bank);
    expect($transfer->status)->toBe(PaymentStatus::AwaitingProof)->and($transfer->expires_at)->not->toBeNull();
    $transfer->forceFill(['status' => PaymentStatus::UnderReview])->save();

    $res = $confirm->execute($transfer, $owner->id, activatePlayer: true);
    expect($res['activated'])->toBeTrue()
        ->and($pPending->fresh()->status)->toBe(PlayerStatus::Active)
        ->and(Subscription::query()->where('player_id', $pPending->id)->where('status', SubscriptionStatus::Paid)->exists())->toBeTrue();

    $pNoCert = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending, 'health_certificate_path' => null]);
    $cash = $record->execute(PaymentPurpose::Registration, '800.00', PaymentMethod::Cash, PaymentSource::Manual, $pNoCert, $plan);
    $res2 = $confirm->execute($cash, $owner->id, activatePlayer: true);
    expect($res2['activated'])->toBeFalse()->and($res2['activationError'])->not->toBeNull()
        ->and($pNoCert->fresh()->status)->toBe(PlayerStatus::Pending);

    $pOnlineOff = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending, 'health_certificate_path' => 'cert.pdf']);
    $instapay = $record->execute(PaymentPurpose::Registration, '800.00', PaymentMethod::Instapay, PaymentSource::App, $pOnlineOff, $plan, $instapayAcc);
    $instapay->forceFill(['status' => PaymentStatus::UnderReview])->save();
    $res3 = $confirm->execute($instapay, $owner->id, activatePlayer: false);
    expect($res3['activated'])->toBeFalse()->and($pOnlineOff->fresh()->status)->toBe(PlayerStatus::Pending);
    Event::assertDispatchedTimes(PaymentConfirmed::class, 3);
});

test('ConfirmPayment refuses expired payments, marks subscriptions paid, and reactivates only billing-suspended players', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $plan = SubscriptionPlan::factory()->create();
    $record = app(RecordPayment::class);
    $confirm = app(ConfirmPayment::class);
    $bank = PaymentAccount::factory()->create(['type' => PaymentAccountType::BankTransfer, 'created_by' => $owner->id]);

    $expired = $record->execute(PaymentPurpose::Subscription, '800.00', PaymentMethod::BankTransfer, PaymentSource::App, null, $plan, $bank, now()->subMinute());
    expect(fn () => $confirm->execute($expired, $owner->id))->toThrow(PaymentNotConfirmable::class);

    $billingSusp = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Suspended, 'suspension_source' => SuspensionSource::Billing]);
    $sub1 = Subscription::factory()->create(['player_id' => $billingSusp->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->subDays(20)]);
    $pay1 = $record->execute(PaymentPurpose::Subscription, '800.00', PaymentMethod::Cash, PaymentSource::Manual, $billingSusp, $plan);
    $sub1->update(['payment_id' => $pay1->id]);
    $confirm->execute($pay1, $owner->id);
    expect($sub1->fresh()->status)->toBe(SubscriptionStatus::Paid)
        ->and($billingSusp->fresh()->status)->toBe(PlayerStatus::Active);

    $manualSusp = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Suspended, 'suspension_source' => SuspensionSource::Manual]);
    $sub2 = Subscription::factory()->create(['player_id' => $manualSusp->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->subDays(20)]);
    $pay2 = $record->execute(PaymentPurpose::Subscription, '800.00', PaymentMethod::Cash, PaymentSource::Manual, $manualSusp, $plan);
    $sub2->update(['payment_id' => $pay2->id]);
    $confirm->execute($pay2, $owner->id);
    expect($manualSusp->fresh()->status)->toBe(PlayerStatus::Suspended);
});

test('ConfirmPrivateBooking requires linked payment to be confirmed', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id]);
    $pkg = PrivatePackage::factory()->create(['location' => PrivateLocation::Outside, 'sessions_count' => 1]);
    $pendingPay = app(RecordPayment::class)->execute(PaymentPurpose::PrivatePackage, '500.00', PaymentMethod::Cash, PaymentSource::Manual, $player);
    $booking = PrivateBooking::factory()->create([
        'branch_id' => $branch->id, 'player_id' => $player->id, 'package_id' => $pkg->id,
        'location' => PrivateLocation::Outside, 'sessions_total' => 1, 'payment_id' => $pendingPay->id,
    ]);
    $slot = new SessionSlot(CarbonImmutable::now()->addDays(2)->setTime(17, 0), CarbonImmutable::now()->addDays(2)->setTime(18, 0));

    expect(fn () => app(ConfirmPrivateBooking::class)->execute($booking, $coach, [$slot], $owner->id))
        ->toThrow(BookingNotConfirmable::class);

    $pendingPay->update(['status' => PaymentStatus::Confirmed, 'paid_at' => now()]);
    expect(app(ConfirmPrivateBooking::class)->execute($booking->fresh(), $coach, [$slot], $owner->id)->status->value)->toBe('confirmed');
});
