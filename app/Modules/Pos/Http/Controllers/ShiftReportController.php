<?php

declare(strict_types=1);

namespace App\Modules\Pos\Http\Controllers;

use App\Modules\Pos\Models\PosShift;
use App\Modules\Pos\Queries\ShiftTotals;
use Illuminate\Contracts\View\View;

final class ShiftReportController
{
    public function __invoke(PosShift $shift, ShiftTotals $totals): View
    {
        $shift->load(['cashier:id,name', 'closer:id,name', 'invoices.player:id,name']);

        return view('pos::shift.report', [
            'shift' => $shift,
            'totals' => $totals->forShift($shift),
        ]);
    }
}
