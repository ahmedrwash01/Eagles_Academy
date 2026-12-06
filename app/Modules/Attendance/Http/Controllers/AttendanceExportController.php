<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Http\Controllers;

use App\Modules\Attendance\Exports\AttendanceRatingsExport;
use App\Modules\Ratings\Support\RatingPeriod;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class AttendanceExportController
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $period = RatingPeriod::parse(is_string($request->query('month')) ? $request->query('month') : null);
        $filename = "attendance-ratings-{$period->format('Y-m')}.xlsx";

        return Excel::download(new AttendanceRatingsExport($period), $filename);
    }
}
