<?php

declare(strict_types=1);

namespace App\Modules\Training\Actions;

use App\Modules\Training\Enums\ScheduleEntryKind;
use App\Modules\Training\Events\ScheduleEntryCancelled;
use App\Modules\Training\Models\Fixture;

final class CancelFixture
{
    public function execute(Fixture $fixture, int $cancelledByUserId): Fixture
    {
        if ($fixture->cancelled_at !== null) {
            return $fixture;
        }

        $fixture->update([
            'cancelled_at' => now(),
            'cancelled_by' => $cancelledByUserId,
        ]);

        ScheduleEntryCancelled::dispatch(ScheduleEntryKind::Match, $fixture->id);

        return $fixture->refresh();
    }
}
