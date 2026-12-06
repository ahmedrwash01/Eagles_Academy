<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Support;

use App\Modules\Lineup\Enums\Formation;

final class FormationLayout
{
    /**
     * @return list<array{index: int, line: int, role: string, x: float, y: float}>
     */
    public static function slots(Formation $formation): array
    {
        $counts = $formation->lineCounts();
        $roles = $formation->lineRoles();
        $lineTotal = count($counts);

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
                    'role' => $roles[$lineIndex],
                    'x' => $x,
                    'y' => $y,
                ];

                $index++;
            }
        }

        return $slots;
    }
}
