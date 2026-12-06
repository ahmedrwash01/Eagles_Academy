<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Actions\CancelPrivateBooking;
use App\Modules\PrivateBookings\Actions\ChangeBookingCoach;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Events\PrivateBookingCancelled;
use App\Modules\PrivateBookings\Events\PrivateBookingCoachChanged;
use App\Modules\PrivateBookings\Exceptions\CoachNotAvailable;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use App\Modules\PrivateBookings\Queries\BookingStats;
use App\Modules\PrivateBookings\Services\SlotSuggester;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Facades\Event;

test('change coach and cancel booking affect future sessions only and abort on conflict', function (): void {
    Event::fake([PrivateBookingCoachChanged::class, PrivateBookingCancelled::class]);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $c1 = Coach::factory()->create(['branch_id' => $branch->id]);
    $c2 = Coach::factory()->create(['branch_id' => $branch->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id]);
    $pkg = PrivatePackage::factory()->create(['location' => PrivateLocation::Outside, 'sessions_count' => 4]);
    $booking = PrivateBooking::factory()->create([
        'branch_id' => $branch->id, 'player_id' => $player->id, 'package_id' => $pkg->id,
        'location' => PrivateLocation::Outside, 'sessions_total' => 4,
        'status' => BookingStatus::Confirmed, 'coach_id' => $c1->id, 'confirmed_at' => now()->subDays(5),
    ]);

    $past = TrainingSession::factory()->create([
        'branch_id' => $branch->id, 'type' => SessionType::Private, 'coach_id' => $c1->id, 'pitch_id' => null,
        'player_id' => $player->id, 'private_booking_id' => $booking->id,
        'starts_at' => now()->subDays(2), 'ends_at' => now()->subDays(2)->addHour(),
    ]);
    $future = TrainingSession::factory()->create([
        'branch_id' => $branch->id, 'type' => SessionType::Private, 'coach_id' => $c1->id, 'pitch_id' => null,
        'player_id' => $player->id, 'private_booking_id' => $booking->id,
        'starts_at' => now()->addDays(3)->setTime(18, 0), 'ends_at' => now()->addDays(3)->setTime(19, 0),
    ]);
    $busy = TrainingSession::factory()->create([
        'branch_id' => $branch->id, 'coach_id' => $c2->id, 'starts_at' => $future->starts_at, 'ends_at' => $future->ends_at,
    ]);

    expect(fn () => app(ChangeBookingCoach::class)->execute($booking, $c2))->toThrow(CoachNotAvailable::class);
    $busy->delete();

    app(ChangeBookingCoach::class)->execute($booking, $c2);
    expect($past->fresh()->coach_id)->toBe($c1->id)->and($future->fresh()->coach_id)->toBe($c2->id);
    Event::assertDispatched(PrivateBookingCoachChanged::class);

    app(CancelPrivateBooking::class)->execute($booking, $owner->id, 'Parent asked');
    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($past->fresh()->cancelled_at)->toBeNull()
        ->and($future->fresh()->cancelled_at)->not->toBeNull();
    Event::assertDispatched(PrivateBookingCancelled::class);
});

test('manual booking creates confirmed payment and updates stats, suggester skips conflicts', function (): void {
    $this->seed(SettingsSeeder::class);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id]);
    $pkg = PrivatePackage::factory()->create(['location' => PrivateLocation::Outside, 'sessions_count' => 2, 'price' => 2200]);

    $this->actingAs($owner)->post(route('private-bookings.store'), [
        'player_id' => $player->id,
        'package_id' => $pkg->id,
        'focus' => BookingFocus::General->value,
        'preferred_days' => [0, 2],
        'preferred_after_time' => '17:00',
        'payment_method' => PaymentMethod::Cash->value,
    ])->assertRedirect();

    $payment = Payment::query()->where('purpose', PaymentPurpose::PrivatePackage)->first();
    expect($payment)->not->toBeNull()
        ->and($payment->status)->toBe(PaymentStatus::Confirmed)
        ->and((float) $payment->amount)->toBe(2200.0)
        ->and(app(BookingStats::class)->fetch()['monthRevenue'])->toBe(2200.0);

    $booking = PrivateBooking::query()->firstOrFail();
    $slots = app(SlotSuggester::class)->suggest($booking, $coach);
    expect($slots)->toHaveCount(2)
        ->and($slots[0]->pitchId)->toBeNull()
        ->and($slots[0]->startsAt->gt(now()))->toBeTrue();
});
