<?php

declare(strict_types=1);

namespace App\Modules\Training\Enums;

enum SessionTimeStatus: string
{
    case Ongoing = 'ongoing';
    case Next = 'next';
    case Upcoming = 'upcoming';
    case Finished = 'finished';
}
