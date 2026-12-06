<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Billing\Actions\ApprovePaymentProof;
use App\Modules\Billing\Actions\InitiatePayment;
use App\Modules\Billing\Actions\RejectPaymentProof;
use App\Modules\Billing\Actions\SubmitPaymentProof;
use App\Modules\Billing\Enums\PaymentAccountType;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\ProofRejectionReason;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Support\PaymentStateMachine;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Actions\BulkCancelSessions;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('CR-1: PaymentStateMachine enforces valid transitions and rejects invalid ones', function (): void {
    expect(PaymentStateMachine::canTransition(PaymentStatus::AwaitingProof, PaymentStatus::UnderReview))->toBeTrue()
        ->and(PaymentStateMachine::canTransition(PaymentStatus::UnderReview, PaymentStatus::Confirmed))->toBeTrue()
        ->and(PaymentStateMachine::canTransition(PaymentStatus::UnderReview, PaymentStatus::Rejected))->toBeTrue()
        ->and(PaymentStateMachine::canTransition(PaymentStatus::Rejected, PaymentStatus::UnderReview))->toBeTrue()
        ->and(PaymentStateMachine::canTransition(PaymentStatus::Confirmed, PaymentStatus::UnderReview))->toBeFalse()
        ->and(PaymentStateMachine::canTransition(PaymentStatus::Cancelled, PaymentStatus::Confirmed))->toBeFalse();

    expect(fn () => PaymentStateMachine::assertTransition(PaymentStatus::AwaitingProof, PaymentStatus::Confirmed))
        ->toThrow(DomainException::class);
});

it('CR-1: submits, rejects, and approves payment proofs with duplicate & verification guards and printable receipt', function (): void {
    Storage::fake('private');
    $branch = Branch::query()->create(['name_ar' => 'الفرع', 'name_en' => 'Main', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch->id]);
    $staff = User::factory()->create(['is_owner' => false, 'branch_id' => $branch->id]);
    UserPageAccess::query()->create(['user_id' => $staff->id, 'page' => PageKey::Subscriptions->value]);

    $account = PaymentAccount::factory()->create(['type' => PaymentAccountType::Wallet, 'created_by' => $owner->id]);
    $plan = SubscriptionPlan::factory()->create(['price' => 500, 'duration_months' => 1]);
    $player = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Pending, 'health_certificate_path' => 'cert.pdf']);

    $payment = app(InitiatePayment::class)->forRegistration($player, $plan, '500.00', PaymentMethod::Wallet, PaymentSource::App, $account);
    expect($payment->status)->toBe(PaymentStatus::AwaitingProof);

    $proofFile = UploadedFile::fake()->image('proof.jpg', 400, 400);
    $proof = app(SubmitPaymentProof::class)->execute($payment, $proofFile, '500.00', now(), PaymentSource::App, 'REF-1', 'Guardian');
    expect($payment->fresh()->status)->toBe(PaymentStatus::UnderReview)
        ->and(Storage::disk('private')->exists($proof->file_path))->toBeTrue();

    $this->actingAs($staff)->get(route('payment-proofs.file', $proof))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

    app(RejectPaymentProof::class)->execute($payment->fresh(), $staff, ProofRejectionReason::Unreadable);
    expect($payment->fresh()->status)->toBe(PaymentStatus::Rejected);

    $proof2 = app(SubmitPaymentProof::class)->execute($payment->fresh(), UploadedFile::fake()->image('proof2.png', 400, 400), '500.00', now(), PaymentSource::Manual, 'REF-2', null, null, $staff);
    expect(fn () => app(ApprovePaymentProof::class)->execute($payment->fresh(), $staff, verifiedInAccount: false))->toThrow(DomainException::class);

    $approved = app(ApprovePaymentProof::class)->execute($payment->fresh(), $staff, verifiedInAccount: true, activatePlayer: true);
    expect($approved['payment']->status)->toBe(PaymentStatus::Confirmed)
        ->and($approved['activated'])->toBeTrue()
        ->and($proof2->fresh()->verified_in_account)->toBeTrue();

    $this->actingAs($staff)->get(route('payments.receipt', $payment))->assertOk();
});

it('Ops: BulkCancelSessions cancels range and ScheduleController scopes coach-linked users', function (): void {
    $branch = Branch::query()->create(['name_ar' => 'الفرع', 'name_en' => 'Main', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch->id]);
    $coachUser = User::factory()->create(['is_owner' => false, 'branch_id' => $branch->id]);
    UserPageAccess::query()->create(['user_id' => $coachUser->id, 'page' => PageKey::Schedule->value]);

    $c1 = Coach::factory()->create(['branch_id' => $branch->id, 'user_id' => $coachUser->id]);
    $c2 = Coach::factory()->create(['branch_id' => $branch->id]);
    $t1 = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $c1->id, 'name_ar' => 'فريق 1']);
    $t2 = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $c2->id, 'name_ar' => 'فريق 2']);

    $s1 = TrainingSession::query()->create(['branch_id' => $branch->id, 'team_id' => $t1->id, 'coach_id' => $c1->id, 'type' => SessionType::Team, 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);
    $s2 = TrainingSession::query()->create(['branch_id' => $branch->id, 'team_id' => $t2->id, 'coach_id' => $c2->id, 'type' => SessionType::Team, 'starts_at' => now()->addHours(3), 'ends_at' => now()->addHours(4)]);

    $this->actingAs($coachUser)->get(route('schedule.index'))->assertOk()->assertSee('فريق 1')->assertDontSee('فريق 2');

    $cancelled = app(BulkCancelSessions::class)->execute(now(), now()->addDay(), $owner->id);
    expect($cancelled)->toBe(2)->and($s1->fresh()->cancelled_at)->not->toBeNull()->and($s2->fresh()->cancelled_at)->not->toBeNull();
});
