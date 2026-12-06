<?php

declare(strict_types=1);

use App\Modules\Billing\Enums\PaymentAccountType;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('serves home, profile, and subscriptions with sibling discount and enforces ownership', function (): void {
    $guardian = Guardian::factory()->create(['phone' => '01011110000', 'password' => 'secret123']);
    $otherGuardian = Guardian::factory()->create(['phone' => '01022220000', 'password' => 'secret123']);

    $firstChild = Player::factory()->create([
        'guardian_id' => $guardian->id,
        'status' => PlayerStatus::Active,
        'activated_at' => now()->subMonth(),
    ]);

    $secondChild = Player::factory()->create([
        'guardian_id' => $guardian->id,
        'status' => PlayerStatus::Active,
        'activated_at' => now()->subWeek(),
    ]);

    $otherPlayer = Player::factory()->create([
        'guardian_id' => $otherGuardian->id,
        'status' => PlayerStatus::Active,
    ]);

    SubscriptionPlan::factory()->create([
        'code' => 'monthly',
        'price' => '1000.00',
        'is_active' => true,
    ]);
    SubscriptionPlan::factory()->create([
        'code' => 'quarterly',
        'price' => '2700.00',
        'is_active' => true,
    ]);

    PrivatePackage::factory()->create([
        'location' => PrivateLocation::InPitch,
        'sessions_count' => 4,
        'price' => '1100.00',
        'is_active' => true,
    ]);

    PaymentAccount::factory()->create([
        'type' => PaymentAccountType::Instapay,
        'is_active' => true,
        'show_in_app' => true,
    ]);

    $token = $guardian->createToken('mobile-parent', ['role:parent'])->plainTextToken;

    $this->withToken($token)
        ->getJson("/api/v1/players/{$secondChild->id}/home")
        ->assertOk()
        ->assertJsonPath('data.player.id', (string) $secondChild->id)
        ->assertJsonPath('data.subscription.amount', 900);

    $this->withToken($token)
        ->getJson("/api/v1/players/{$secondChild->id}")
        ->assertOk()
        ->assertJsonPath('data.account_status', 'active');

    $this->withToken($token)
        ->getJson("/api/v1/players/{$secondChild->id}/subscriptions")
        ->assertOk()
        ->assertJsonPath('data.subscription_offer.monthly', 900)
        ->assertJsonPath('data.private_offers.0.type', 'inside');

    $this->withToken($token)
        ->getJson("/api/v1/players/{$otherPlayer->id}/home")
        ->assertForbidden();
});

it('creates payment with repricing, idempotency, duplicate guard, and uploads proof', function (): void {
    Storage::fake('local');

    $guardian = Guardian::factory()->create(['phone' => '01033330000', 'password' => 'secret123']);
    $player = Player::factory()->create([
        'guardian_id' => $guardian->id,
        'status' => PlayerStatus::Pending,
    ]);

    SubscriptionPlan::factory()->create([
        'code' => 'monthly',
        'price' => '850.00',
        'is_active' => true,
    ]);

    $account = PaymentAccount::factory()->create([
        'type' => PaymentAccountType::Instapay,
        'is_active' => true,
        'show_in_app' => true,
    ]);

    $token = $guardian->createToken('mobile-parent', ['role:parent'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/payments', [
            'player_id' => (string) $player->id,
            'kind' => 'subscription',
            'title' => 'monthly',
            'amount' => 500,
            'reference' => 'monthly',
            'method' => 'instapay',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['amount']);

    $createResponse = $this->withToken($token)
        ->withHeader('Idempotency-Key', 'idem-pay-1')
        ->postJson('/api/v1/payments', [
            'player_id' => (string) $player->id,
            'kind' => 'subscription',
            'title' => 'monthly',
            'amount' => 850,
            'reference' => 'monthly',
            'method' => 'instapay',
            'payment_account_id' => $account->id,
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending');

    $paymentId = (string) $createResponse->json('data.payment_id');

    // Same Idempotency-Key returns the same payment without creating a duplicate
    $this->withToken($token)
        ->withHeader('Idempotency-Key', 'idem-pay-1')
        ->postJson('/api/v1/payments', [
            'player_id' => (string) $player->id,
            'kind' => 'subscription',
            'title' => 'monthly',
            'amount' => 850,
            'reference' => 'monthly',
            'method' => 'instapay',
        ])
        ->assertCreated()
        ->assertJsonPath('data.payment_id', $paymentId);

    // Different Idempotency-Key triggers duplicate pending payment guard
    $this->withToken($token)
        ->withHeader('Idempotency-Key', 'idem-pay-2')
        ->postJson('/api/v1/payments', [
            'player_id' => (string) $player->id,
            'kind' => 'subscription',
            'title' => 'monthly',
            'amount' => 850,
            'reference' => 'monthly',
            'method' => 'instapay',
        ])
        ->assertUnprocessable();

    $this->withToken($token)
        ->post("/api/v1/payments/{$paymentId}/proof", [
            'proof' => UploadedFile::fake()->image('receipt.jpg'),
            'reference_number' => 'INSTA-9988',
            'sender_phone' => '01033330000',
        ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.proof_status', 'pending_review');

    $payment = Payment::withoutBranchScope()->findOrFail((int) $paymentId);
    expect($payment->status)->toBe(PaymentStatus::UnderReview)
        ->and(PaymentProof::query()->where('payment_id', $payment->id)->exists())->toBeTrue();
});

it('creates private booking for active player and initiates payment for it', function (): void {
    $guardian = Guardian::factory()->create(['phone' => '01044440000', 'password' => 'secret123']);
    $inactive = Player::factory()->create(['guardian_id' => $guardian->id, 'status' => PlayerStatus::Pending]);
    $active = Player::factory()->create(['guardian_id' => $guardian->id, 'status' => PlayerStatus::Active]);

    PrivatePackage::factory()->create([
        'location' => PrivateLocation::InPitch,
        'sessions_count' => 4,
        'price' => '1100.00',
        'is_active' => true,
    ]);

    PaymentAccount::factory()->create([
        'type' => PaymentAccountType::Instapay,
        'is_active' => true,
        'show_in_app' => true,
    ]);

    $token = $guardian->createToken('mobile-parent', ['role:parent'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/private-bookings', [
            'player_id' => (string) $inactive->id,
            'offer' => 'inside-4',
            'preferred_days' => ['sun', 'tue'],
        ])
        ->assertForbidden();

    $bookingRes = $this->withToken($token)
        ->postJson('/api/v1/private-bookings', [
            'player_id' => (string) $active->id,
            'offer' => 'inside-4',
            'preferred_days' => ['sun', 'tue'],
            'preferred_time' => 'after 18:00',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'awaiting_coach');

    $pbId = (string) $bookingRes->json('data.id');

    $this->withToken($token)
        ->postJson('/api/v1/payments', [
            'player_id' => (string) $active->id,
            'kind' => 'privateTraining',
            'title' => 'Private 4 sessions',
            'amount' => 1100,
            'reference' => $pbId,
            'method' => 'instapay',
        ])
        ->assertCreated()
        ->assertJsonPath('data.amount', 1100);
});
