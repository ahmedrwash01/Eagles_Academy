<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingSource;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Collection;

final class DemoPrivateBookingsSeeder
{
    /**
     * @param  Collection<int, Coach>  $coaches
     * @param  Collection<int, Pitch>  $pitches
     */
    public function seed(Branch $branch, User $owner, Collection $coaches, Collection $pitches): void
    {
        if (PrivateBooking::withoutBranchScope()->where('branch_id', $branch->id)->exists()) {
            return;
        }

        $players = Player::withoutBranchScope()->where('branch_id', $branch->id)->orderBy('id')->take(12)->get()->values();
        $packages = PrivatePackage::query()->orderBy('location')->orderBy('sessions_count')->get();
        if ($players->isEmpty() || $packages->isEmpty() || $coaches->isEmpty()) {
            return;
        }

        $gkCoach = $coaches->firstWhere('trains_goalkeepers', true) ?? $coaches->firstOrFail();
        if (! $gkCoach->trains_goalkeepers) {
            $gkCoach->update(['trains_goalkeepers' => true]);
        }

        $activeCoaches = $coaches->where('is_on_leave', false)->values();
        $mainCoach = $activeCoaches->first() ?? $coaches->firstOrFail();
        $pitchId = $pitches->first()?->id;
        $inPitchPkg = $packages->firstWhere('location', PrivateLocation::InPitch) ?? $packages->firstOrFail();
        $outsidePkg = $packages->firstWhere('location', PrivateLocation::Outside) ?? $packages->last();

        $pendingSpecs = [
            [$players->get(0), $inPitchPkg, BookingFocus::General, $mainCoach->id, [0, 2], '17:00', 120],
            [$players->get(1), $outsidePkg, BookingFocus::General, null, [1, 3], '18:00', 45],
            [$players->get(2), $inPitchPkg, BookingFocus::Goalkeepers, $gkCoach->id, [4, 5], '16:00', 15],
        ];
        foreach ($pendingSpecs as [$player, $pkg, $focus, $prefCoachId, $days, $after, $minsAgo]) {
            if ($player === null) {
                continue;
            }
            $payment = $this->makePayment($branch, $owner, $player, (float) $pkg->price);
            PrivateBooking::withoutBranchScope()->create([
                'branch_id' => $branch->id, 'player_id' => $player->id, 'package_id' => $pkg->id,
                'focus' => $focus, 'source' => BookingSource::App, 'status' => BookingStatus::Pending,
                'location' => $pkg->location, 'sessions_total' => $pkg->sessions_count,
                'amount' => $pkg->price, 'session_minutes' => 60, 'preferred_coach_id' => $prefCoachId,
                'preferred_days' => $days, 'preferred_after_time' => $after, 'payment_id' => $payment->id,
                'created_at' => now()->subMinutes($minsAgo),
            ]);
        }

        for ($i = 0; $i < 7; $i++) {
            $player = $players->get(($i + 3) % $players->count());
            $isOutside = $i % 3 === 1;
            $pkg = $isOutside ? $outsidePkg : $inPitchPkg;
            $focus = $i === 2 ? BookingFocus::Goalkeepers : BookingFocus::General;
            $coach = $i === 2 ? $gkCoach : ($activeCoaches->get($i % max(1, $activeCoaches->count())) ?? $mainCoach);
            if ($player === null) {
                continue;
            }

            $payment = $this->makePayment($branch, $owner, $player, 1400.0);
            $booking = PrivateBooking::withoutBranchScope()->create([
                'branch_id' => $branch->id, 'player_id' => $player->id, 'package_id' => $pkg->id,
                'focus' => $focus, 'source' => $i % 2 === 0 ? BookingSource::Manual : BookingSource::App,
                'status' => BookingStatus::Confirmed, 'location' => $pkg->location,
                'sessions_total' => $pkg->sessions_count, 'amount' => $pkg->price, 'session_minutes' => 60,
                'preferred_days' => [0, 2], 'preferred_after_time' => '16:00', 'payment_id' => $payment->id,
                'coach_id' => $coach->id, 'confirmed_at' => now()->subDays(10 - $i), 'confirmed_by' => $owner->id,
            ]);

            $pastCount = $i < 3 ? 2 : 1;
            $futureCount = $i === 6 ? 1 : 2;
            $seq = 1;
            for ($p = 0; $p < $pastCount; $p++) {
                $start = now()->subDays(7 - $p * 2)->setTime(16 + ($i % 3), 0);
                TrainingSession::withoutBranchScope()->create([
                    'branch_id' => $branch->id, 'type' => SessionType::Private, 'coach_id' => $coach->id,
                    'pitch_id' => $isOutside ? null : $pitchId, 'player_id' => $player->id,
                    'private_booking_id' => $booking->id, 'sequence' => $seq++,
                    'starts_at' => $start, 'ends_at' => $start->copy()->addHour(),
                ]);
            }
            for ($f = 0; $f < $futureCount; $f++) {
                $start = now()->addDays(1 + $f * 2)->setTime(17 + ($i % 3), 0);
                TrainingSession::withoutBranchScope()->create([
                    'branch_id' => $branch->id, 'type' => SessionType::Private, 'coach_id' => $coach->id,
                    'pitch_id' => $isOutside ? null : $pitchId, 'player_id' => $player->id,
                    'private_booking_id' => $booking->id, 'sequence' => $seq++,
                    'starts_at' => $start, 'ends_at' => $start->copy()->addHour(),
                ]);
            }
        }

        $cancelPlayer = $players->last();
        PrivateBooking::withoutBranchScope()->create([
            'branch_id' => $branch->id, 'player_id' => $cancelPlayer->id, 'package_id' => $inPitchPkg->id,
            'focus' => BookingFocus::General, 'source' => BookingSource::App, 'status' => BookingStatus::Cancelled,
            'location' => $inPitchPkg->location, 'sessions_total' => $inPitchPkg->sessions_count,
            'amount' => $inPitchPkg->price, 'session_minutes' => 60, 'preferred_days' => [1],
            'cancelled_at' => now()->subDays(3), 'cancelled_by' => $owner->id,
            'cancellation_reason' => 'Parent travel schedule',
        ]);
    }

    private function makePayment(Branch $branch, User $owner, Player $player, float $amount): Payment
    {
        return Payment::withoutBranchScope()->create([
            'branch_id' => $branch->id,
            'player_id' => $player->id,
            'purpose' => PaymentPurpose::PrivatePackage,
            'description' => 'Private training package',
            'amount' => $amount,
            'method' => PaymentMethod::Cash,
            'status' => PaymentStatus::Confirmed,
            'source' => PaymentSource::Manual,
            'paid_at' => now()->startOfMonth()->addDay(),
            'confirmed_by' => $owner->id,
        ]);
    }
}
