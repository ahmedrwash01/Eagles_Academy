<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Enums;

enum WidgetSlot: string
{
    case Stats = 'stats';
    case Primary = 'primary';
    case Secondary = 'secondary';
    case Alerts = 'alerts';
}
