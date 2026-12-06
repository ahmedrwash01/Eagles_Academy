<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Exports\TransactionsExport;
use App\Modules\Finance\Http\Requests\FinanceRangeRequest;
use App\Modules\Finance\Queries\TransactionsQuery;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class FinanceExportController
{
    public function __invoke(FinanceRangeRequest $request, TransactionsQuery $transactionsQuery): BinaryFileResponse
    {
        $range = $request->toRange();
        $tab = $request->string('tab')->toString() ?: 'all';
        $rows = $transactionsQuery->allForRange($range, $tab);
        $suffix = $range->range === 'year' ? (string) $range->start->year : $range->start->format('Y-m');

        return Excel::download(new TransactionsExport($rows), "finance-{$suffix}.xlsx");
    }
}
