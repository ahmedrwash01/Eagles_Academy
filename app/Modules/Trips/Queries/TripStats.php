<?php

declare(strict_types=1);

namespace App\Modules\Trips\Queries;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Models\Trip;

final class TripStats
{
    /** @return array{registered: int, paid: int, unpaid: int, seats_left: int, revenue: string} */
    public function forTrip(Trip $trip): array
    {
        $active = $trip->registrations()
            ->where('status', RegistrationStatus::Registered->value)
            ->with('payment:id,status,amount')
            ->get();

        $paid = 0;
        $unpaid = 0;
        $revenueCents = 0;

        foreach ($active as $reg) {
            if ($reg->payment !== null && $reg->payment->status === PaymentStatus::Confirmed) {
                $paid++;
                $revenueCents += (int) round(((float) $reg->payment->amount) * 100);
            } else {
                $unpaid++;
            }
        }

        return [
            'registered' => $active->count(),
            'paid' => $paid,
            'unpaid' => $unpaid,
            'seats_left' => max(0, $trip->seats_total - $active->count()),
            'revenue' => number_format($revenueCents / 100, 2, '.', ''),
        ];
    }
}
