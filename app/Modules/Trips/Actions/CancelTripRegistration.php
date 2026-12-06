<?php

declare(strict_types=1);

namespace App\Modules\Trips\Actions;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Models\TripRegistration;
use DomainException;

final class CancelTripRegistration
{
    public function handle(TripRegistration $registration, int $userId): TripRegistration
    {
        $registration->loadMissing('payment');

        if ($registration->payment !== null && $registration->payment->status === PaymentStatus::Confirmed) {
            throw new DomainException(__('trips::messages.errors.cancel_unpaid_only'));
        }

        $registration->update([
            'status' => RegistrationStatus::Cancelled,
            'cancelled_at' => now(),
            'cancelled_by' => $userId,
        ]);

        return $registration;
    }
}
