<?php

declare(strict_types=1);

namespace App\Modules\Pos\Enums;

enum DiscountType: string
{
    case None = 'none';
    case Sibling = 'sibling';
    case Manual = 'manual';
}
