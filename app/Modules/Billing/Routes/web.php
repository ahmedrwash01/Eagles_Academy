<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Billing\Http\Controllers\BillingRulesController;
use App\Modules\Billing\Http\Controllers\LateRemindersController;
use App\Modules\Billing\Http\Controllers\OfferPricesController;
use App\Modules\Billing\Http\Controllers\PaymentConfirmationController;
use App\Modules\Billing\Http\Controllers\PaymentProofController;
use App\Modules\Billing\Http\Controllers\PaymentReceiptController;
use App\Modules\Billing\Http\Controllers\RemindSubscriptionController;
use App\Modules\Billing\Http\Controllers\SubscriptionFreezeController;
use App\Modules\Billing\Http\Controllers\SubscriptionsPageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'page:'.PageKey::Subscriptions->value])->group(function (): void {
    Route::get('/subscriptions', SubscriptionsPageController::class)->name('subscriptions.index');
    Route::post('/payments/{payment}/confirm', PaymentConfirmationController::class)->name('payments.confirm');
    Route::get('/payment-proofs/{proof}/file', [PaymentProofController::class, 'viewFile'])->name('payment-proofs.file');
    Route::post('/payments/{payment}/proofs', [PaymentProofController::class, 'store'])->middleware('throttle:search')->name('payments.proofs.store');
    Route::post('/payments/{payment}/proofs/approve', [PaymentProofController::class, 'approve'])->name('payments.proofs.approve');
    Route::post('/payments/{payment}/proofs/reject', [PaymentProofController::class, 'reject'])->name('payments.proofs.reject');
    Route::post('/payments/{payment}/cancel', [PaymentProofController::class, 'cancel'])->name('payments.cancel');
    Route::get('/payments/{payment}/receipt', PaymentReceiptController::class)->name('payments.receipt');
    Route::post('/players/{player}/freeze', [SubscriptionFreezeController::class, 'store'])->name('subscriptions.freeze');
    Route::delete('/subscription-freezes/{freeze}', [SubscriptionFreezeController::class, 'destroy'])->name('subscriptions.unfreeze');
    Route::post('/subscriptions/remind-all', LateRemindersController::class)->name('subscriptions.remind-all');
    Route::post('/subscriptions/{subscription}/remind', RemindSubscriptionController::class)->name('subscriptions.remind');
    Route::put('/subscriptions/offers', [OfferPricesController::class, 'update'])->name('offers.update');
    Route::put('/subscriptions/rules', [BillingRulesController::class, 'update'])->name('billing-rules.update');
});
