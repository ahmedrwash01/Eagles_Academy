<?php

declare(strict_types=1);

namespace App\Modules\Pos\Services;

final class DiscountAllocator
{
    /**
     * @param  list<string>  $grossAmounts
     * @return list<string>
     */
    public function split(array $grossAmounts, string $discountAmount): array
    {
        if ($grossAmounts === []) {
            return [];
        }

        $cents = array_map(static fn (string $v): int => max(0, (int) round(((float) $v) * 100)), $grossAmounts);
        $totalCents = array_sum($cents);
        $discountCents = min($totalCents, max(0, (int) round(((float) $discountAmount) * 100)));

        if ($totalCents === 0 || $discountCents === 0) {
            return array_fill(0, count($cents), '0.00');
        }

        $shares = array_fill(0, count($cents), 0);
        $allocated = 0;
        $lastEligibleIdx = null;

        foreach ($cents as $idx => $lineCents) {
            if ($lineCents <= 0) {
                continue;
            }
            $lastEligibleIdx = $idx;
            $share = intdiv($lineCents * $discountCents, $totalCents);
            $shares[$idx] = $share;
            $allocated += $share;
        }

        $remainder = $discountCents - $allocated;
        if ($remainder > 0 && $lastEligibleIdx !== null) {
            $shares[$lastEligibleIdx] += $remainder;
        }

        return array_map(static fn (int $c): string => number_format($c / 100, 2, '.', ''), $shares);
    }
}
