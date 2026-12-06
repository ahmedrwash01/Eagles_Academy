<?php

declare(strict_types=1);

namespace App\Modules\Pos\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class PosShiftClosed
{
    use Dispatchable;

    public function __construct(
        public readonly int $shiftId,
        public readonly int $branchId,
        public readonly string $expectedCash,
        public readonly string $countedCash,
        public readonly string $difference,
    ) {}
}
