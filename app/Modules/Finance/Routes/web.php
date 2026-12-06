<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Finance\Http\Controllers\CashboxCountController;
use App\Modules\Finance\Http\Controllers\ExpenseCategoryController;
use App\Modules\Finance\Http\Controllers\ExpenseController;
use App\Modules\Finance\Http\Controllers\ExpenseReceiptController;
use App\Modules\Finance\Http\Controllers\FinanceExportController;
use App\Modules\Finance\Http\Controllers\FinancePageController;
use App\Modules\Finance\Http\Controllers\FinanceReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Finance->value])
    ->prefix('finance')
    ->group(function (): void {
        Route::get('/', FinancePageController::class)->name('finance.index');
        Route::get('/report', FinanceReportController::class)->name('finance.report');
        Route::get('/export', FinanceExportController::class)->name('finance.export');

        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::get('/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
        Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::get('/expenses/{expense}/receipt', ExpenseReceiptController::class)->name('expenses.receipt');

        Route::post('/expense-categories', [ExpenseCategoryController::class, 'store'])->name('expense-categories.store');
        Route::put('/expense-categories/{category}', [ExpenseCategoryController::class, 'update'])->name('expense-categories.update');
        Route::delete('/expense-categories/{category}', [ExpenseCategoryController::class, 'destroy'])->name('expense-categories.destroy');

        Route::post('/cashbox/count', CashboxCountController::class)->name('cashbox.count');
    });
