<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

enum PushStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
