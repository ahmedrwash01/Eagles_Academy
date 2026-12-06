<?php

declare(strict_types=1);

namespace App\Modules\Training\Actions;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Training\DTOs\PitchData;
use App\Modules\Training\Models\Pitch;

final class CreatePitch
{
    public function __construct(private readonly CurrentBranch $currentBranch) {}

    public function execute(PitchData $data): Pitch
    {
        return Pitch::query()->create([
            'branch_id' => $this->currentBranch->id(),
            'name_ar' => $data->nameAr,
            'name_en' => $data->nameEn,
            'surface' => $data->surface,
            'size' => $data->size,
            'is_owned' => $data->isOwned,
            'hourly_rent' => $data->isOwned ? null : $data->hourlyRent,
            'has_lighting' => $data->hasLighting,
        ]);
    }
}
