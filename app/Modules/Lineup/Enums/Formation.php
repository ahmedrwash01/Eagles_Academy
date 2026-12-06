<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Enums;

enum Formation: string
{
    case FourThreeThree = '4-3-3';
    case FourFourTwo = '4-4-2';
    case ThreeFiveTwo = '3-5-2';
    case FourTwoThreeOne = '4-2-3-1';

    /**
     * @return list<int>
     */
    public function lineCounts(): array
    {
        return match ($this) {
            self::FourThreeThree => [1, 4, 3, 3],
            self::FourFourTwo => [1, 4, 4, 2],
            self::ThreeFiveTwo => [1, 3, 5, 2],
            self::FourTwoThreeOne => [1, 4, 2, 3, 1],
        };
    }

    /**
     * @return list<string>
     */
    public function lineRoles(): array
    {
        return match ($this) {
            self::FourTwoThreeOne => ['GK', 'DEF', 'MID', 'MID', 'FWD'],
            default => ['GK', 'DEF', 'MID', 'FWD'],
        };
    }
}
