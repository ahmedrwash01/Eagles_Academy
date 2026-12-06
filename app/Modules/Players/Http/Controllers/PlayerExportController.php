<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Controllers;

use App\Modules\Billing\Queries\PlayerBillingStates;
use App\Modules\Players\Exports\PlayersExport;
use App\Modules\Players\Http\Requests\PlayerIndexRequest;
use App\Modules\Players\Queries\PlayerIndexQuery;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final readonly class PlayerExportController
{
    public function __construct(
        private PlayerIndexQuery $indexQuery,
        private PlayerBillingStates $billingStates,
    ) {}

    public function __invoke(PlayerIndexRequest $request): BinaryFileResponse
    {
        $export = new PlayersExport(
            $request->filters(),
            $this->indexQuery,
            $this->billingStates,
        );

        $filename = 'players-'.now()->format('Y-m-d').'.xlsx';

        return Excel::download($export, $filename);
    }
}
