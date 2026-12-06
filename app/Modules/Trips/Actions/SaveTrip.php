<?php

declare(strict_types=1);

namespace App\Modules\Trips\Actions;

use App\Modules\Shared\Services\ImageStorage;
use App\Modules\Trips\DTOs\TripData;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Events\TripRegistrationOpened;
use App\Modules\Trips\Models\Trip;
use Illuminate\Support\Facades\DB;

final class SaveTrip
{
    public function __construct(
        private readonly ImageStorage $images,
    ) {}

    public function handle(?Trip $trip, TripData $data, int $branchId, int $userId): Trip
    {
        $coverPath = $this->resolveCoverPath($trip, $data);
        $opensNow = $data->status === TripStatus::Published
            && ($data->registrationOpensAt === null || $data->registrationOpensAt->lte(now()));
        $shouldNotify = $opensNow && $data->notifyOnPublish && $trip?->registration_notified_at === null;

        $saved = DB::transaction(function () use ($trip, $data, $branchId, $userId, $coverPath, $shouldNotify): Trip {
            $record = $trip ?? new Trip(['branch_id' => $branchId, 'created_by' => $userId]);
            $record->fill([
                'title_ar' => $data->titleAr,
                'title_en' => $data->titleEn,
                'description_ar' => $data->descriptionAr,
                'description_en' => $data->descriptionEn,
                'program_ar' => $data->programAr,
                'program_en' => $data->programEn,
                'includes_ar' => $data->includesAr,
                'includes_en' => $data->includesEn,
                'destination' => $data->destination,
                'meeting_point' => $data->meetingPoint,
                'starts_on' => $data->startsOn,
                'ends_on' => $data->endsOn,
                'price' => $data->price,
                'seats_total' => $data->seatsTotal,
                'registration_opens_at' => $data->registrationOpensAt,
                'payment_due_on' => $data->paymentDueOn,
                'cover_image_path' => $coverPath,
                'status' => $data->status,
                'notify_on_publish' => $data->notifyOnPublish,
                'registration_notified_at' => $shouldNotify ? now() : $record->registration_notified_at,
            ]);
            $record->save();

            return $record;
        });

        if ($shouldNotify) {
            TripRegistrationOpened::dispatch($saved->id, $saved->seats_total, (string) $saved->price);
        }

        return $saved;
    }

    private function resolveCoverPath(?Trip $trip, TripData $data): ?string
    {
        $current = $trip?->cover_image_path;

        if ($data->coverImage !== null) {
            return $this->images->store($data->coverImage, 'trips', $current);
        }

        if ($data->removeCover && $current !== null) {
            $this->images->delete($current);

            return null;
        }

        return $current;
    }
}
