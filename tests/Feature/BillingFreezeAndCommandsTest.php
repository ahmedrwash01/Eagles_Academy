<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Actions\EndDueFreezes;
use App\Modules\Billing\Actions\ExpirePendingPayments;
use App\Modules\Billing\Actions\FreezeSubscription;
use App\Modules\Billing\Actions\GenerateRenewals;
use App\Modules\Billing\Actions\RemindLateSubscriptions;
use App\Modules\Billing\Actions\SendDueReminders;
use App\Modules\Billing\Actions\SuspendOverdueAccounts;
use App\Modules\Billing\Actions\UnfreezeSubscription;
use App\Modules\Billing\Enums\FreezeReason;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\SubscriptionDueSoon;
use App\Modules\Billing\Events\SubscriptionFrozen;
use App\Modules\Billing\Events\SubscriptionUnfrozen;
use App\Modules\Billing\Exceptions\FreezeNotAllowed;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\SuspensionSource;
use App\Modules\Players\Events\PlayerSuspended;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Facades\Event;

test('freeze, early unfreeze recalculation, limits, and EndDueFreezes work', function (): void {
    Event::fake([SubscriptionFrozen::class, SubscriptionUnfrozen::class]);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $plan = SubscriptionPlan::factory()->create();
    $pending = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending]);
    $active = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);
    $sub = Subscription::factory()->create([
        'player_id' => $active->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Unpaid,
        'period_end' => now()->addDays(10)->toDateString(), 'due_on' => now()->addDays(2)->toDateString(),
    ]);

    $freezeAction = app(FreezeSubscription::class);
    expect(fn () => $freezeAction->execute($pending, FreezeReason::Injury, 10))->toThrow(FreezeNotAllowed::class);
    expect(fn () => $freezeAction->execute($active, FreezeReason::Injury, 40))->toThrow(FreezeNotAllowed::class);

    $origEnd = $sub->period_end->toDateString();
    $freeze = $freezeAction->execute($active, FreezeReason::Travel, 10, $owner->id);
    expect($active->fresh()->status)->toBe(PlayerStatus::Frozen)
        ->and($sub->fresh()->status)->toBe(SubscriptionStatus::Frozen)
        ->and($sub->fresh()->period_end->toDateString())->toBe(now()->addDays(20)->toDateString());

    app(UnfreezeSubscription::class)->execute($freeze);
    expect($active->fresh()->status)->toBe(PlayerStatus::Active)
        ->and($sub->fresh()->status)->toBe(SubscriptionStatus::Unpaid)
        ->and($sub->fresh()->period_end->toDateString())->toBe($origEnd);

    expect(fn () => $freezeAction->execute($active->fresh(), FreezeReason::Other, 5))->toThrow(FreezeNotAllowed::class);
    $freeze->update(['ended_at' => null, 'ends_on' => now()->subDay()->toDateString()]);
    $active->update(['status' => PlayerStatus::Frozen]);
    $sub->update(['status' => SubscriptionStatus::Frozen, 'frozen_from_status' => 'unpaid']);
    expect(app(EndDueFreezes::class)->execute())->toBe(1)->and($active->fresh()->status)->toBe(PlayerStatus::Active);
});

test('GenerateRenewals, SuspendOverdueAccounts, ExpirePendingPayments, SendDueReminders, and RemindLateSubscriptions work', function (): void {
    Event::fake([PlayerSuspended::class, SubscriptionDueSoon::class]);
    $branch = Branch::factory()->create();
    $guardian = Guardian::factory()->create();
    $plan = SubscriptionPlan::factory()->create(['price' => 800]);

    $p1 = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'status' => PlayerStatus::Active, 'activated_at' => now()->subDays(20)]);
    $p2 = Player::factory()->create(['branch_id' => $branch->id, 'guardian_id' => $guardian->id, 'status' => PlayerStatus::Active, 'activated_at' => now()->subDays(10)]);
    $frozenP = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Frozen]);

    Subscription::factory()->create(['player_id' => $p1->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Paid, 'period_end' => now()->addDays(3)->toDateString()]);
    Subscription::factory()->create(['player_id' => $p2->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Paid, 'period_end' => now()->addDays(3)->toDateString()]);
    Subscription::factory()->create(['player_id' => $frozenP->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Frozen, 'due_on' => now()->subDays(25)->toDateString(), 'period_end' => now()->addDays(2)->toDateString()]);

    expect(app(GenerateRenewals::class)->execute())->toBe(2)
        ->and(app(GenerateRenewals::class)->execute())->toBe(0);
    $p2Sub = Subscription::query()->where('player_id', $p2->id)->where('status', SubscriptionStatus::Unpaid)->firstOrFail();
    expect((float) $p2Sub->discount_amount)->toBe(80.0)->and((float) $p2Sub->amount)->toBe(720.0);

    $p2Sub->update(['due_on' => now()->subDays(20)->toDateString()]);
    expect(app(SuspendOverdueAccounts::class)->execute())->toBe(1)
        ->and($p2->fresh()->status)->toBe(PlayerStatus::Suspended)
        ->and($p2->fresh()->suspension_source)->toBe(SuspensionSource::Billing)
        ->and($frozenP->fresh()->status)->toBe(PlayerStatus::Frozen);

    Payment::withoutBranchScope()->create([
        'branch_id' => $branch->id, 'purpose' => PaymentPurpose::Subscription, 'amount' => 800,
        'method' => PaymentMethod::BankTransfer, 'status' => PaymentStatus::AwaitingProof, 'source' => PaymentSource::App,
        'expires_at' => now()->subMinute(),
    ]);
    expect(app(ExpirePendingPayments::class)->execute())->toBe(1);

    $p1Sub = Subscription::query()->where('player_id', $p1->id)->where('status', SubscriptionStatus::Unpaid)->firstOrFail();
    $p1Sub->update(['due_on' => now()->addDays(3)->toDateString()]);
    expect(app(SendDueReminders::class)->execute()['before'])->toBe(1)
        ->and(app(SendDueReminders::class)->execute()['before'])->toBe(0);

    $p1Sub->update(['due_on' => now()->subDays(10)->toDateString()]);
    expect(app(RemindLateSubscriptions::class)->execute())->toBe(['queued' => 2, 'skipped' => 0])
        ->and(app(RemindLateSubscriptions::class)->execute())->toBe(['queued' => 0, 'skipped' => 2]);
});
