<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\BillingCalendar;
use App\Modules\Billing\Services\BillingRulesProvider;
use App\Modules\Billing\Services\SiblingDiscount;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('PaymentMethod::requiresAccount and BillingRules snapshot work', function (): void {
    expect(PaymentMethod::Card->requiresAccount())->toBeFalse()
        ->and(PaymentMethod::Cash->requiresAccount())->toBeFalse()
        ->and(PaymentMethod::Wallet->requiresAccount())->toBeTrue()
        ->and(PaymentMethod::Instapay->requiresAccount())->toBeTrue()
        ->and(PaymentMethod::BankTransfer->requiresAccount())->toBeTrue();

    $rules = app(BillingRulesProvider::class)->get();
    expect($rules->dueMode)->toBe('fixed_day')
        ->and($rules->dueDay)->toBe(15)
        ->and($rules->graceDays)->toBe(7);
});

test('BillingCalendar handles fixed_day, day clipping, quarterly, and registration_date modes', function (): void {
    $settings = app(SettingsRepository::class);
    $calendar = app(BillingCalendar::class);
    $monthly = SubscriptionPlan::factory()->create(['duration_months' => 1, 'price' => 800]);
    $quarterly = SubscriptionPlan::factory()->create(['duration_months' => 3, 'price' => 2100]);

    $settings->set(SettingKey::SubscriptionDueMode, 'fixed_day');
    $settings->set(SettingKey::SubscriptionDueDay, '28');
    $p = $calendar->firstPeriod(CarbonImmutable::parse('2026-01-10'), $monthly);
    expect($p['period_start']->toDateString())->toBe('2026-01-10')
        ->and($p['period_end']->toDateString())->toBe('2026-01-27');

    $prev = new Subscription(['period_end' => CarbonImmutable::parse('2026-01-27')]);
    $nextFeb = $calendar->nextPeriod($prev, $monthly);
    expect($nextFeb['period_start']->toDateString())->toBe('2026-01-28')
        ->and($nextFeb['due_on']->toDateString())->toBe('2026-01-28')
        ->and($nextFeb['period_end']->toDateString())->toBe('2026-02-27');

    $qPeriod = $calendar->nextPeriod($prev, $quarterly);
    expect($qPeriod['period_end']->toDateString())->toBe('2026-04-27');

    $settings->set(SettingKey::SubscriptionDueMode, 'registration_date');
    $reg = $calendar->firstPeriod(CarbonImmutable::parse('2026-03-05'), $monthly);
    expect($reg['period_end']->toDateString())->toBe('2026-04-04')
        ->and($reg['due_on']->toDateString())->toBe('2026-03-05');
});

test('SiblingDiscount discounts subsequent active siblings only and ignores inactive ones', function (): void {
    $branch = Branch::factory()->create();
    $guardian = Guardian::factory()->create();
    $p1 = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'status' => PlayerStatus::Active, 'activated_at' => now()->subDays(10)]);
    $p2 = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'status' => PlayerStatus::Active, 'activated_at' => now()->subDays(5)]);
    $p3Pending = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'status' => PlayerStatus::Pending]);
    $single = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active, 'activated_at' => now()->subDay()]);

    $disc = app(SiblingDiscount::class);
    expect($disc->forPlayer($p1, '800.00'))->toBe(['discount' => '0.00', 'net' => '800.00'])
        ->and($disc->forPlayer($p2, '800.00'))->toBe(['discount' => '80.00', 'net' => '720.00'])
        ->and($disc->forPlayer($p3Pending, '800.00'))->toBe(['discount' => '80.00', 'net' => '720.00'])
        ->and($disc->forPlayer($single, '800.00'))->toBe(['discount' => '0.00', 'net' => '800.00']);
});

test('SubscriptionRules excludes frozen and pending-payment subscriptions from lateness', function (): void {
    $rules = app(SubscriptionRules::class);
    $today = CarbonImmutable::today();

    $frozen = new Subscription(['status' => SubscriptionStatus::Frozen, 'due_on' => $today->subDays(30)]);
    $late = new Subscription(['status' => SubscriptionStatus::Unpaid, 'due_on' => $today->subDays(10)]);
    $overdue = new Subscription(['status' => SubscriptionStatus::Unpaid, 'due_on' => $today->subDays(20)]);
    $withPending = new Subscription(['status' => SubscriptionStatus::Unpaid, 'due_on' => $today->subDays(20), 'payment_id' => 1]);
    $withPending->setRelation('payment', new Payment(['status' => PaymentStatus::Pending]));

    expect($rules->isLate($frozen, $today))->toBeFalse()
        ->and($rules->isLate($late, $today))->toBeTrue()
        ->and($rules->isOverdueForSuspension($late, $today))->toBeFalse()
        ->and($rules->isOverdueForSuspension($overdue, $today))->toBeTrue()
        ->and($rules->isLate($withPending, $today))->toBeFalse();
});
