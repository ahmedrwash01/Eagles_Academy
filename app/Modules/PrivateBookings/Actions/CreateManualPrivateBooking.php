<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Actions;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\PrivateBookings\DTOs\NewBooking;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingSource;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use Illuminate\Support\Facades\DB;

final class CreateManualPrivateBooking
{
    public function __construct(
        private readonly CreatePrivateBooking $createBooking,
        private readonly CurrentBranch $currentBranch,
    ) {}

    /** @param array<string, mixed> $validated */
    public function execute(array $validated, int $actorId): PrivateBooking
    {
        $package = PrivatePackage::query()->findOrFail((int) $validated['package_id']);

        return DB::transaction(function () use ($validated, $package, $actorId): PrivateBooking {
            $payment = Payment::query()->create([
                'branch_id' => $this->currentBranch->id(),
                'player_id' => (int) $validated['player_id'],
                'purpose' => PaymentPurpose::PrivatePackage,
                'description' => $package->sessions_count.' '.__($package->location->labelKey()),
                'amount' => $package->price,
                'method' => PaymentMethod::from((string) $validated['payment_method']),
                'status' => PaymentStatus::Confirmed,
                'source' => PaymentSource::Manual,
                'paid_at' => now(),
                'confirmed_by' => $actorId,
            ]);

            /** @var list<int> $days */
            $days = array_values(array_map('intval', $validated['preferred_days'] ?? []));

            return $this->createBooking->execute(new NewBooking(
                playerId: (int) $validated['player_id'],
                packageId: $package->id,
                focus: BookingFocus::from((string) $validated['focus']),
                source: BookingSource::Manual,
                preferredCoachId: isset($validated['preferred_coach_id']) ? (int) $validated['preferred_coach_id'] : null,
                preferredDays: $days,
                preferredAfterTime: $validated['preferred_after_time'] ?? null,
                preferredNotes: $validated['preferred_notes'] ?? null,
                paymentId: $payment->id,
            ));
        });
    }
}
