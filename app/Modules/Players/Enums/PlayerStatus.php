<?php

declare(strict_types=1);

namespace App\Modules\Players\Enums;

enum PlayerStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
    case Frozen = 'frozen';
    case Rejected = 'rejected';
}
