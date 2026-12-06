<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Inventory\Http\Controllers\ProductController;
use App\Modules\Inventory\Http\Controllers\StockController;
use App\Modules\Pos\Http\Controllers\CheckoutController;
use App\Modules\Pos\Http\Controllers\CustomerSearchController;
use App\Modules\Pos\Http\Controllers\HoldController;
use App\Modules\Pos\Http\Controllers\InvoiceController;
use App\Modules\Pos\Http\Controllers\PosController;
use App\Modules\Pos\Http\Controllers\QuoteController;
use App\Modules\Pos\Http\Controllers\ShiftController;
use App\Modules\Pos\Http\Controllers\ShiftReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Pos->value])
    ->prefix('pos')
    ->group(function (): void {
        Route::get('/', PosController::class)->name('pos.index');
        Route::post('/quote', QuoteController::class)->name('pos.quote');
        Route::get('/customers/search', CustomerSearchController::class)->name('pos.customers.search');
        Route::post('/checkout', CheckoutController::class)->name('pos.checkout');
        Route::post('/hold', HoldController::class)->name('pos.hold');
        Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('pos.invoices.cancel');
        Route::post('/invoices/{invoice}/return', [InvoiceController::class, 'return'])->name('pos.invoices.return');
        Route::get('/invoices/{invoice}/receipt', [InvoiceController::class, 'receipt'])->name('pos.invoices.receipt');
        Route::post('/shift/open', [ShiftController::class, 'open'])->name('pos.shift.open');
        Route::get('/shift', [ShiftController::class, 'show'])->name('pos.shift.show');
        Route::post('/shift/{shift}/close', [ShiftController::class, 'close'])->name('pos.shift.close');
        Route::get('/shift/{shift}/report', ShiftReportController::class)->name('pos.shift.report');

        Route::get('/inventory/products/create', [ProductController::class, 'create'])->name('pos.inventory.products.create');
        Route::post('/inventory/products', [ProductController::class, 'store'])->name('pos.inventory.products.store');
        Route::get('/inventory/products/{product}/edit', [ProductController::class, 'edit'])->name('pos.inventory.products.edit');
        Route::put('/inventory/products/{product}', [ProductController::class, 'update'])->name('pos.inventory.products.update');
        Route::post('/inventory/stock', [StockController::class, 'store'])->name('pos.inventory.stock.store');
    });
