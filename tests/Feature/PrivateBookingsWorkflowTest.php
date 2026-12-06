<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Actions\ConfirmPrivateBooking;
use App\Modules\PrivateBookings\Actions\ScheduleBookingSessions;
use App\Modules\PrivateBookings\DTOs\SessionSlot;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Events\PrivateBookingConfirmed;
use App\Modules\PrivateBookings\Exceptions\BookingNotConfirmable;
use App\Modules\PrivateBookings\Exceptions\CoachNotAvailable;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;

test('confirm booking creates sessions atomically and rolls back on conflict', function (): void {
    Event::fake([PrivateBookingConfirmed::class]);
    $this->seed(SettingsSeeder::class);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    $pkg = PrivatePackage::factory()->create(['location' => PrivateLocation::InPitch, 'sessions_count' => 2]);
    $booking = PrivateBooking::factory()->create([
        'branch_id' => $branch->id, 'player_id' => $player->id, 'package_id' => $pkg->id,
        'location' => PrivateLocation::InPitch, 'sessions_total' => 2, 'status' => BookingStatus::Pending,
    ]);

    $s1 = CarbonImmutable::now()->addDays(2)->setTime(16, 0);
    $s2 = CarbonImmutable::now()->addDays(4)->setTime(16, 0);
    TrainingSession::factory()->create([
        'branch_id' => $branch->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id,
        'starts_at' => $s2, 'ends_at' => $s2->addHour(),
    ]);

    expect(fn () => app(ConfirmPrivateBooking::class)->execute($booking, $coach, [
        new SessionSlot($s1, $s1->addHour(), $pitch->id),
        new SessionSlot($s2, $s2->addHour(), $pitch->id),
    ], $owner->id))->toThrow(BookingNotConfirmable::class);

    expect($booking->fresh()->status)->toBe(BookingStatus::Pending)
        ->and(TrainingSession::query()->where('private_booking_id', $booking->id)->count())->toBe(0);

    $s2Free = $s2->addHours(2);
    $confirmed = app(ConfirmPrivateBooking::class)->execute($booking, $coach, [
        new SessionSlot($s1, $s1->addHour(), $pitch->id),
        new SessionSlot($s2Free, $s2Free->addHour(), $pitch->id),
    ], $owner->id);

    expect($confirmed->status)->toBe(BookingStatus::Confirmed)
        ->and(TrainingSession::query()->where('private_booking_id', $booking->id)->count())->toBe(2);
    Event::assertDispatched(PrivateBookingConfirmed::class);
});

test('guards reject wrong slot count, non-pending, goalkeeper mismatch, on-leave, and past slots', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);
    $normalCoach = Coach::factory()->create(['branch_id' => $branch->id, 'trains_goalkeepers' => false]);
    $leaveCoach = Coach::factory()->create(['branch_id' => $branch->id, 'is_on_leave' => true, 'trains_goalkeepers' => true]);
    $gkCoach = Coach::factory()->create(['branch_id' => $branch->id, 'trains_goalkeepers' => true]);
    $player = Player::factory()->create(['branch_id' => $branch->id]);
    $pkg = PrivatePackage::factory()->create(['location' => PrivateLocation::Outside, 'sessions_count' => 1]);
    $booking = PrivateBooking::factory()->create([
        'branch_id' => $branch->id, 'player_id' => $player->id, 'package_id' => $pkg->id,
        'location' => PrivateLocation::Outside, 'sessions_total' => 1, 'focus' => BookingFocus::Goalkeepers,
    ]);
    $future = CarbonImmutable::now()->addDays(2)->setTime(17, 0);
    $past = CarbonImmutable::now()->subDay()->setTime(17, 0);

    $confirm = app(ConfirmPrivateBooking::class);
    expect(fn () => $confirm->execute($booking, $normalCoach, [new SessionSlot($future, $future->addHour())], $owner->id))
        ->toThrow(CoachNotAvailable::class);
    expect(fn () => $confirm->execute($booking, $leaveCoach, [new SessionSlot($future, $future->addHour())], $owner->id))
        ->toThrow(CoachNotAvailable::class);
    expect(fn () => $confirm->execute($booking, $gkCoach, [new SessionSlot($past, $past->addHour())], $owner->id))
        ->toThrow(BookingNotConfirmable::class);
    expect(fn () => $confirm->execute($booking, $gkCoach, [], $owner->id))
        ->toThrow(BookingNotConfirmable::class);

    $confirmed = $confirm->execute($booking, $gkCoach, [new SessionSlot($future, $future->addHour())], $owner->id);
    expect(fn () => $confirm->execute($confirmed, $gkCoach, [new SessionSlot($future->addDay(), $future->addDay()->addHour())], $owner->id))
        ->toThrow(BookingNotConfirmable::class);

    $partial = PrivateBooking::factory()->create([
        'branch_id' => $branch->id, 'player_id' => $player->id, 'package_id' => $pkg->id,
        'location' => PrivateLocation::Outside, 'sessions_total' => 2, 'status' => BookingStatus::Confirmed, 'coach_id' => $gkCoach->id,
    ]);
    TrainingSession::factory()->create([
        'branch_id' => $branch->id, 'type' => SessionType::Private, 'coach_id' => $gkCoach->id,
        'pitch_id' => null, 'player_id' => $player->id, 'private_booking_id' => $partial->id,
        'starts_at' => $future->addDays(3), 'ends_at' => $future->addDays(3)->addHour(),
    ]);
    $added = app(ScheduleBookingSessions::class)->execute($partial, $gkCoach, [
        new SessionSlot($future->addDays(5), $future->addDays(5)->addHour()),
    ]);
    expect($added)->toHaveCount(1);
});
