<?php

declare(strict_types=1);

namespace App\Modules\Players\Enums;

enum RegistrationSource: string
{
    case App = 'app';
    case Pos = 'pos';
    case Manual = 'manual';
}
