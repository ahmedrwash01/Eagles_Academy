<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Http\Controllers;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Coaches\Models\Coach;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Queries\ActivePackages;
use App\Modules\PrivateBookings\Queries\BookingsList;
use App\Modules\PrivateBookings\Queries\BookingStats;
use App\Modules\PrivateBookings\Queries\CoachAvailability;
use App\Modules\PrivateBookings\Services\SlotSuggester;
use App\Modules\PrivateBookings\Support\BookingRules;
use App\Modules\Training\Models\Pitch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class PrivateBookingsPageController
{
    public function __invoke(
        Request $request,
        BookingStats $stats,
        BookingsList $list,
        ActivePackages $activePackages,
        CoachAvailability $coachAvailability,
        SlotSuggester $suggester,
        AccessService $access,
    ): View {
        /** @var User $user */
        $user = $request->user();
        $statusFilter = $request->string('status')->toString() ?: null;
        $listData = $list->fetch($statusFilter);

        $selectedBooking = $request->filled('booking')
            ? PrivateBooking::query()
                ->with(['player.team', 'package', 'preferredCoach', 'coach', 'sessions.pitch', 'sessions.coach'])
                ->find($request->integer('booking'))
            : null;

        $coaches = collect();
        $suggestedSlots = [];
        $pitches = collect();
        $selectedCoachId = null;

        if ($selectedBooking !== null && $this->needsSchedulingPanel($selectedBooking)) {
            $previewCoach = $this->resolvePreviewCoach($selectedBooking, $request->integer('coach_id') ?: null);
            $selectedCoachId = $selectedBooking->coach_id ?? $previewCoach?->id;
            if ($previewCoach !== null) {
                $suggestedSlots = $suggester->suggest($selectedBooking, $previewCoach);
            }
            $coaches = $coachAvailability->forBooking($selectedBooking, $suggestedSlots);
            $pitches = Pitch::query()->orderBy('name_ar')->get(['id', 'name_ar', 'name_en']);
        }

        return view('private-bookings::index', [
            'stats' => $stats->fetch(),
            'counts' => $listData['counts'],
            'bookings' => $listData['bookings'],
            'statusFilter' => $statusFilter ?? 'all',
            'activePackages' => $activePackages->fetch(),
            'selectedBooking' => $selectedBooking,
            'selectedCoachId' => $selectedCoachId,
            'coaches' => $coaches,
            'suggestedSlots' => $suggestedSlots,
            'pitches' => $pitches,
            'canOpenSchedule' => $access->canAccess($user, PageKey::Schedule),
        ]);
    }

    private function needsSchedulingPanel(PrivateBooking $booking): bool
    {
        if ($booking->status === BookingStatus::Pending) {
            return true;
        }

        return $booking->status === BookingStatus::Confirmed && BookingRules::unscheduled($booking) > 0;
    }

    private function resolvePreviewCoach(PrivateBooking $booking, ?int $requestedCoachId): ?Coach
    {
        $candidateId = $requestedCoachId ?? $booking->coach_id ?? $booking->preferred_coach_id;
        if ($candidateId !== null) {
            $coach = Coach::query()->find($candidateId);
            if ($coach !== null && ! $coach->is_on_leave) {
                return $coach;
            }
        }

        return Coach::query()
            ->where('is_on_leave', false)
            ->when($booking->focus === BookingFocus::Goalkeepers, static fn ($q) => $q->where('trains_goalkeepers', true))
            ->orderBy('name')
            ->first();
    }
}
