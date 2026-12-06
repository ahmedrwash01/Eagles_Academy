<?php

declare(strict_types=1);

namespace App\Modules\Players\Enums;

enum KitItem: string
{
    case Training = 'training';
    case Match = 'match';
    case Jacket = 'jacket';
}
