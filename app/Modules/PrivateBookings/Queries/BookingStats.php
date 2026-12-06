<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Queries;

use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Queries\ConfirmedPaymentTotals;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Support\BookingRules;
use App\Modules\Shared\Support\AcademyWeek;
use App\Modules\Training\Enums\ScheduleEntryKind;
use App\Modules\Training\Queries\ScheduleEntries;
use Carbon\CarbonImmutable;

final class BookingStats
{
    public function __construct(
        private readonly ScheduleEntries $entries,
        private readonly ConfirmedPaymentTotals $paymentTotals,
    ) {}

    /**
     * @return array{
     *     pendingCount: int,
     *     latestPendingAt: ?CarbonImmutable,
     *     weekTotal: int,
     *     weekInPitch: int,
     *     weekOutside: int,
     *     remainingSessions: int,
     *     activePackagesCount: int,
     *     monthRevenue: float
     * }
     */
    public function fetch(): array
    {
        $pendingCount = PrivateBooking::query()->where('status', BookingStatus::Pending)->count();
        $latestRaw = PrivateBooking::query()->where('status', BookingStatus::Pending)->max('created_at');
        $latestPendingAt = $latestRaw !== null ? CarbonImmutable::parse((string) $latestRaw) : null;

        $week = AcademyWeek::forDate();
        $weekPrivate = $this->entries->between($week->start, $week->end)
            ->where('kind', ScheduleEntryKind::Private);
        $weekInPitch = $weekPrivate->whereNotNull('pitchId')->count();
        $weekOutside = $weekPrivate->whereNull('pitchId')->count();

        $confirmed = PrivateBooking::query()
            ->where('status', BookingStatus::Confirmed)
            ->with(['sessions' => static fn ($q) => $q->whereNull('cancelled_at')->select(['id', 'private_booking_id', 'ends_at', 'cancelled_at'])])
            ->get();

        $remainingSessions = 0;
        $activePackagesCount = 0;
        $now = now();

        foreach ($confirmed as $booking) {
            if (BookingRules::isActivePackage($booking, $now)) {
                $activePackagesCount++;
                $remainingSessions += BookingRules::remaining($booking, $now);
            }
        }

        return [
            'pendingCount' => $pendingCount,
            'latestPendingAt' => $latestPendingAt,
            'weekTotal' => $weekInPitch + $weekOutside,
            'weekInPitch' => $weekInPitch,
            'weekOutside' => $weekOutside,
            'remainingSessions' => $remainingSessions,
            'activePackagesCount' => $activePackagesCount,
            'monthRevenue' => $this->paymentTotals->sum(PaymentPurpose::PrivatePackage),
        ];
    }
}
