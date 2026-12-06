<?php

declare(strict_types=1);

namespace App\Modules\Academy\Support;

final class AgeRangeLabel
{
    public static function format(int $min, int $max): string
    {
        if ($min === $max) {
            return trans_choice('academy::messages.teams.age_single', $min, ['count' => $min]);
        }

        return trans_choice('academy::messages.teams.age_range', $max, [
            'min' => $min,
            'max' => $max,
        ]);
    }
}
