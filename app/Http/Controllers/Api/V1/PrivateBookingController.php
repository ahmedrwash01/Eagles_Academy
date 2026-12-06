<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\V1\Support\ApiIdempotency;
use App\Http\Api\V1\Support\PlayerAccess;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingSource;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class PrivateBookingController
{
    public function store(Request $request, SettingsRepository $settings): JsonResponse
    {
        if ($cached = ApiIdempotency::recall($request, 'private-bookings.store')) {
            return $cached;
        }

        $validated = $request->validate([
            'player_id' => ['required'],
            'offer' => ['required', 'string', 'regex:/^(inside|outside)-\d+$/'],
            'preferred_days' => ['required', 'array', 'min:1'],
            'preferred_days.*' => ['required', 'string', 'in:sat,sun,mon,tue,wed,thu,fri'],
            'preferred_time' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $player = PlayerAccess::resolveOwnedPlayer($request, (string) $validated['player_id']);
        PlayerAccess::assertActive($player);

        [$locKey, $sessionsRaw] = explode('-', (string) $validated['offer'], 2);
        $location = $locKey === 'inside' ? PrivateLocation::InPitch : PrivateLocation::Outside;
        $sessions = (int) $sessionsRaw;

        $package = PrivatePackage::query()
            ->where('location', $location)
            ->where('sessions_count', $sessions)
            ->where('is_active', true)
            ->first();

        if ($package === null) {
            throw ValidationException::withMessages([
                'offer' => [app()->getLocale() === 'en' ? 'Selected private offer is unavailable.' : 'عرض التدريب الخاص غير متاح.'],
            ]);
        }

        $dayMap = ['sun' => 0, 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6];
        $preferredDays = array_values(array_unique(array_map(
            static fn (string $day): int => $dayMap[$day],
            $validated['preferred_days'],
        )));

        $notesParts = array_filter([
            $validated['address'] ?? null,
            $validated['notes'] ?? null,
        ]);

        $booking = PrivateBooking::query()->create([
            'branch_id' => $player->branch_id,
            'player_id' => $player->id,
            'package_id' => $package->id,
            'focus' => BookingFocus::General,
            'source' => BookingSource::App,
            'status' => BookingStatus::Pending,
            'location' => $location,
            'sessions_total' => $package->sessions_count,
            'amount' => $package->price,
            'session_minutes' => $settings->int(SettingKey::DefaultSessionMinutes),
            'preferred_days' => $preferredDays,
            'preferred_after_time' => $validated['preferred_time'] ?? null,
            'preferred_notes' => $notesParts !== [] ? implode(' — ', $notesParts) : null,
        ]);

        $body = [
            'data' => [
                'id' => 'pb-'.$booking->id,
                'status' => 'awaiting_coach',
                'amount' => (float) $booking->amount,
            ],
        ];

        ApiIdempotency::store($request, 'private-bookings.store', $body, 201);

        return response()->json($body, 201);
    }
}
