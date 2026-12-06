<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Queries;

use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class BookingsList
{
    /**
     * @return array{
     *     counts: array{all: int, pending: int, confirmed: int, cancelled: int},
     *     bookings: LengthAwarePaginator<int, PrivateBooking>
     * }
     */
    public function fetch(?string $status = null): array
    {
        $rawCounts = PrivateBooking::query()
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as aggregate')
            ->pluck('aggregate', 'status');

        $pending = (int) ($rawCounts[BookingStatus::Pending->value] ?? 0);
        $confirmed = (int) ($rawCounts[BookingStatus::Confirmed->value] ?? 0);
        $cancelled = (int) ($rawCounts[BookingStatus::Cancelled->value] ?? 0);

        $query = PrivateBooking::query()
            ->with([
                'player:id,name,birth_date,guardian_id',
                'player.guardian:id,name,phone,address',
                'package:id,location,sessions_count',
                'preferredCoach:id,name',
                'coach:id,name',
                'payment:id,method,amount',
            ])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        $filterStatus = BookingStatus::tryFrom((string) $status);
        if ($filterStatus !== null) {
            $query->where('status', $filterStatus);
        }

        return [
            'counts' => [
                'all' => $pending + $confirmed + $cancelled,
                'pending' => $pending,
                'confirmed' => $confirmed,
                'cancelled' => $cancelled,
            ],
            'bookings' => $query->paginate(10)->withQueryString(),
        ];
    }
}
