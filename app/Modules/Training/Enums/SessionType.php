<?php

declare(strict_types=1);

namespace App\Modules\Training\Enums;

enum SessionType: string
{
    case Team = 'team';
    case Goalkeepers = 'goalkeepers';
    case Private = 'private';
}
