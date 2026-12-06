<?php

declare(strict_types=1);

namespace App\Modules\Trips\Actions;

use App\Modules\Shared\Services\ImageStorage;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;
use DomainException;

final class DeleteTrip
{
    public function __construct(
        private readonly ImageStorage $images,
    ) {}

    public function handle(Trip $trip): void
    {
        if ($trip->status !== TripStatus::Draft || $trip->registrations()->exists()) {
            throw new DomainException(__('trips::messages.errors.cannot_delete'));
        }

        $this->images->delete($trip->cover_image_path);
        $trip->delete();
    }
}
