<?php

declare(strict_types=1);

namespace App\Modules\Pos\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Pos\Events\PosShiftClosed;

final class PosShiftClosedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return PosShiftClosed::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof PosShiftClosed) {
            return null;
        }

        return new ActivityDraft(
            action: 'pos.shift_closed',
            subjectType: 'pos_shift',
            subjectId: $event->shiftId,
            params: [
                'id' => $event->shiftId,
                'difference' => $event->difference,
            ],
            linkRoute: 'pos.index',
        );
    }
}
