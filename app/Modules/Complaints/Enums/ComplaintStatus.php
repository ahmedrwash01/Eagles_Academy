<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Enums;

enum ComplaintStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
}
