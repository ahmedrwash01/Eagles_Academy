<?php

declare(strict_types=1);

namespace App\Modules\Training\Enums;

enum LineupStatus: string
{
    case None = 'none';
    case Draft = 'draft';
    case Published = 'published';
}
