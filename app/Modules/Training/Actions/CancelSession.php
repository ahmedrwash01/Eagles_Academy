<?php

declare(strict_types=1);

namespace App\Modules\Training\Actions;

use App\Modules\Training\Enums\ScheduleEntryKind;
use App\Modules\Training\Events\ScheduleEntryCancelled;
use App\Modules\Training\Models\TrainingSession;

final class CancelSession
{
    public function execute(TrainingSession $session, int $cancelledByUserId): TrainingSession
    {
        if ($session->cancelled_at !== null) {
            return $session;
        }

        $session->update([
            'cancelled_at' => now(),
            'cancelled_by' => $cancelledByUserId,
        ]);

        ScheduleEntryCancelled::dispatch(ScheduleEntryKind::fromSessionType($session->type), $session->id);

        return $session->refresh();
    }
}
