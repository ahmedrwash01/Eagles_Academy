<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Support;

use App\Modules\Lineup\Enums\Formation;
use App\Modules\Lineup\Models\LineupFormation;

final class FormationLayout
{
    /**
     * @return list<array{index: int, line: int, role: string, x: float, y: float}>
     */
    public static function slots(Formation|string $formation): array
    {
        if ($formation instanceof Formation) {
            return self::slotsFromCounts($formation->lineCounts());
        }

        $enum = Formation::tryFrom($formation);
        $db = LineupFormation::activeList()->firstWhere('name', $formation);
        if ($db !== null && is_array($db->line_counts) && $db->line_counts !== []) {
            return self::slotsFromCounts(array_map('intval', $db->line_counts));
        }

        if ($enum !== null) {
            return self::slotsFromCounts($enum->lineCounts());
        }

        $parsed = LineupFormation::parsePattern($formation);
        if ($parsed !== null) {
            return self::slotsFromCounts($parsed);
        }

        return self::slotsFromCounts(Formation::FourThreeThree->lineCounts());
    }

    /**
     * @param  list<int>  $counts
     * @return list<array{index: int, line: int, role: string, x: float, y: float}>
     */
    public static function slotsFromCounts(array $counts): array
    {
        $lineTotal = count($counts);
        $roles = self::rolesForLineCount($lineTotal);

        $slots = [];
        $index = 0;

        foreach ($counts as $lineIndex => $playersInLine) {
            $x = $lineTotal === 1
                ? 10.0
                : round(9.0 + ($lineIndex / ($lineTotal - 1)) * 77.0, 2);

            for ($pos = 0; $pos < $playersInLine; $pos++) {
                $y = round((($pos + 1) / ($playersInLine + 1)) * 100.0, 2);

                $slots[] = [
                    'index' => $index,
                    'line' => $lineIndex,
                    'role' => $roles[$lineIndex] ?? 'MID',
                    'x' => $x,
                    'y' => $y,
                ];

                $index++;
            }
        }

        return $slots;
    }

    /**
     * @return list<string>
     */
    private static function rolesForLineCount(int $lineTotal): array
    {
        return match ($lineTotal) {
            1 => ['GK'],
            2 => ['GK', 'FWD'],
            3 => ['GK', 'DEF', 'FWD'],
            4 => ['GK', 'DEF', 'MID', 'FWD'],
            5 => ['GK', 'DEF', 'MID', 'MID', 'FWD'],
            default => array_merge(['GK', 'DEF'], array_fill(0, max(0, $lineTotal - 3), 'MID'), ['FWD']),
        };
    }
}
