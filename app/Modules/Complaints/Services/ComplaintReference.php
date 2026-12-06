<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class ComplaintReference
{
    public function next(?Carbon $date = null): string
    {
        $at = $date ?? now();
        $year = $at->year;

        $number = DB::transaction(function () use ($year): int {
            DB::table('complaint_counters')->insertOrIgnore([
                'year' => $year,
                'last_number' => 0,
            ]);

            $row = DB::table('complaint_counters')
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            $next = ($row !== null ? (int) $row->last_number : 0) + 1;

            DB::table('complaint_counters')
                ->where('year', $year)
                ->update(['last_number' => $next]);

            return $next;
        });

        return 'NS-'.$at->format('md').'-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
}
