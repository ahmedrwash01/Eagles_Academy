<?php

declare(strict_types=1);

namespace App\Modules\Training\Actions;

use App\Modules\Training\DTOs\PitchData;
use App\Modules\Training\Models\Pitch;

final class UpdatePitch
{
    public function execute(Pitch $pitch, PitchData $data): Pitch
    {
        $pitch->update([
            'name_ar' => $data->nameAr,
            'name_en' => $data->nameEn,
            'surface' => $data->surface,
            'size' => $data->size,
            'is_owned' => $data->isOwned,
            'hourly_rent' => $data->isOwned ? null : $data->hourlyRent,
            'has_lighting' => $data->hasLighting,
        ]);

        return $pitch->refresh();
    }
}
