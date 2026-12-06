<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Exports;

use Carbon\CarbonImmutable;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

final class AttendanceRatingsExport implements Export, WithMultipleSheets
{
    public function __construct(private readonly CarbonImmutable $period) {}

    /**
     * @return array<int, object>
     */
    public function sheets(): array
    {
        return [
            new AttendanceSheetExport($this->period),
            new RatingsSheetExport($this->period),
        ];
    }
}
