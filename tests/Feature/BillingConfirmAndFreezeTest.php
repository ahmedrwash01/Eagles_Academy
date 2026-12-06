<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Actions\ConfirmPayment;
use App\Modules\Billing\Actions\EndDueFreezes;
use App\Modules\Billing\Actions\FreezeSubscription;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Actions\UnfreezeSubscription;
use App\Modules\Billing\Enums\FreezeReason;
use App\Modules\Billing\Enums\PaymentAccountType;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Exceptions\FreezeNotAllowed;
use App\Modules\Billing\Exceptions\PaymentNotConfirmable;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\SuspensionSource;
use App\Modules\Players\Models\Player;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;

test('RecordPayment sets proof window expiry; ConfirmPayment handles registration, activation, and expiry', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $plan = SubscriptionPlan::factory()->create(['duration_months' => 1, 'price' => 800]);
    $p1 = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending, 'health_certificate_path' => 'cert.pdf']);
    $p2 = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending, 'health_certificate_path' => null]);
    $bank = PaymentAccount::factory()->create(['type' => PaymentAccountType::BankTransfer, 'created_by' => $owner->id]);

    $transfer = app(RecordPayment::class)->execute(PaymentPurpose::Registration, '800.00', PaymentMethod::BankTransfer, PaymentSource::App, $p1, $plan, $bank);
    expect($transfer->status)->toBe(PaymentStatus::AwaitingProof)->and($transfer->expires_at)->not->toBeNull();
    $transfer->forceFill(['status' => PaymentStatus::UnderReview])->save();

    $res1 = app(ConfirmPayment::class)->execute($transfer, $owner->id, activatePlayer: true);
    expect($res1['activated'])->toBeTrue()
        ->and($p1->fresh()->status)->toBe(PlayerStatus::Active)
        ->and(Subscription::query()->where('player_id', $p1->id)->where('status', SubscriptionStatus::Paid)->exists())->toBeTrue();

    $cashNoCert = app(RecordPayment::class)->execute(PaymentPurpose::Registration, '800.00', PaymentMethod::Cash, PaymentSource::Manual, $p2, $plan);
    $res2 = app(ConfirmPayment::class)->execute($cashNoCert, $owner->id, activatePlayer: true);
    expect($res2['activated'])->toBeFalse()
        ->and($res2['activationError'])->not->toBeNull()
        ->and($p2->fresh()->status)->toBe(PlayerStatus::Pending);

    $expired = Payment::factory()->create(['branch_id' => $branch->id, 'status' => PaymentStatus::Pending, 'expires_at' => now()->subMinute()]);
    expect(fn () => app(ConfirmPayment::class)->execute($expired, $owner->id))->toThrow(PaymentNotConfirmable::class);
});

test('ConfirmPayment respects activatePlayer flag and reactivates only billing-suspended players', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $plan = SubscriptionPlan::factory()->create(['duration_months' => 1, 'price' => 800]);
    $instapayAcc = PaymentAccount::factory()->create(['type' => PaymentAccountType::Instapay, 'created_by' => $owner->id]);

    $pending = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending, 'health_certificate_path' => 'c.pdf']);
    $online = app(RecordPayment::class)->execute(PaymentPurpose::Registration, '800.00', PaymentMethod::Instapay, PaymentSource::App, $pending, $plan, $instapayAcc);
    $online->forceFill(['status' => PaymentStatus::UnderReview])->save();
    $res = app(ConfirmPayment::class)->execute($online, $owner->id, activatePlayer: false);
    expect($res['activated'])->toBeFalse()->and($pending->fresh()->status)->toBe(PlayerStatus::Pending);

    $billingSusp = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Suspended, 'suspension_source' => SuspensionSource::Billing]);
    $sub1 = Subscription::factory()->create(['player_id' => $billingSusp->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Unpaid, 'due_on' => now()->subDays(20)]);
    $pay1 = app(RecordPayment::class)->execute(PaymentPurpose::Subscription, '800.00', PaymentMethod::Cash, PaymentSource::Manual, $billingSusp, $plan);
    $sub1->update(['payment_id' => $pay1->id]);
    app(ConfirmPayment::class)->execute($pay1, $owner->id);
    expect($billingSusp->fresh()->status)->toBe(PlayerStatus::Active)
        ->and($billingSusp->fresh()->suspension_source)->toBeNull()
        ->and($sub1->fresh()->status)->toBe(SubscriptionStatus::Paid);

    $manualSusp = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Suspended, 'suspension_source' => SuspensionSource::Manual]);
    $sub2 = Subscription::factory()->create(['player_id' => $manualSusp->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Unpaid]);
    $pay2 = app(RecordPayment::class)->execute(PaymentPurpose::Subscription, '800.00', PaymentMethod::Cash, PaymentSource::Manual, $manualSusp, $plan);
    $sub2->update(['payment_id' => $pay2->id]);
    app(ConfirmPayment::class)->execute($pay2, $owner->id);
    expect($manualSusp->fresh()->status)->toBe(PlayerStatus::Suspended);
});

test('freeze validates rules, shifts dates, recalculates on early unfreeze, and EndDueFreezes ends expired freezes', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $pending = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending]);
    $active = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);
    $sub = Subscription::factory()->create([
        'player_id' => $active->id, 'status' => SubscriptionStatus::Unpaid,
        'period_end' => now()->addDays(20)->toDateString(), 'due_on' => now()->addDays(5)->toDateString(),
    ]);

    $freezeAction = app(FreezeSubscription::class);
    expect(fn () => $freezeAction->execute($pending, FreezeReason::Injury, 10, $owner->id))->toThrow(FreezeNotAllowed::class);
    expect(fn () => $freezeAction->execute($active, FreezeReason::Injury, 45, $owner->id))->toThrow(FreezeNotAllowed::class);

    $origEnd = $sub->period_end->toDateString();
    $freeze = $freezeAction->execute($active, FreezeReason::Travel, 10, $owner->id);
    expect($active->fresh()->status)->toBe(PlayerStatus::Frozen)
        ->and($sub->fresh()->status)->toBe(SubscriptionStatus::Frozen)
        ->and($sub->fresh()->period_end->toDateString())->toBe(now()->addDays(30)->toDateString());

    app(UnfreezeSubscription::class)->execute($freeze);
    expect($active->fresh()->status)->toBe(PlayerStatus::Active)
        ->and($sub->fresh()->status)->toBe(SubscriptionStatus::Unpaid)
        ->and($sub->fresh()->period_end->toDateString())->toBe($origEnd);

    expect(fn () => $freezeAction->execute($active->fresh(), FreezeReason::Other, 5, $owner->id))->toThrow(FreezeNotAllowed::class);

    app(SettingsRepository::class)->set(SettingKey::FreezesPerSeason, '2');
    $freeze2 = $freezeAction->execute($active->fresh(), FreezeReason::Injury, 5, $owner->id);
    $freeze2->update(['ends_on' => now()->toDateString()]);
    expect(app(EndDueFreezes::class)->execute())->toBe(1)
        ->and($active->fresh()->status)->toBe(PlayerStatus::Active);
});
