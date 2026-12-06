<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Services\ExpenseReceiptStorage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExpenseReceiptController
{
    public function __invoke(Expense $expense, ExpenseReceiptStorage $storage): StreamedResponse
    {
        if ($expense->receipt_path === null || $expense->receipt_path === '') {
            abort(404);
        }

        return $storage->stream($expense->receipt_path);
    }
}
