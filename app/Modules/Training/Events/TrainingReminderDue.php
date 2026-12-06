<?php

declare(strict_types=1);

namespace App\Modules\Training\Events;

use App\Modules\Training\Enums\ScheduleEntryKind;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class TrainingReminderDue
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly ScheduleEntryKind $kind,
        public readonly int $entryId,
    ) {}
}
