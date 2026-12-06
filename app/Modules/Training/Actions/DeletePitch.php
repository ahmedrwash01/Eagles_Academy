<?php

declare(strict_types=1);

namespace App\Modules\Training\Actions;

use App\Modules\Training\Exceptions\PitchCannotBeDeleted;
use App\Modules\Training\Models\Pitch;

final class DeletePitch
{
    public function execute(Pitch $pitch): void
    {
        $now = now();

        if ($pitch->sessions()->notCancelled()->where('ends_at', '>=', $now)->exists()) {
            throw PitchCannotBeDeleted::hasFutureEntries();
        }

        if ($pitch->fixtures()->notCancelled()->where('kickoff_at', '>=', $now)->exists()) {
            throw PitchCannotBeDeleted::hasFutureEntries();
        }

        $pitch->delete();
    }
}
