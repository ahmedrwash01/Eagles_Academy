<?php

declare(strict_types=1);

namespace App\Modules\Finance;

use App\Modules\Billing\Events\PaymentConfirmed;
use App\Modules\Finance\Listeners\RecordCashPaymentToCashbox;
use App\Modules\Finance\Models\CashboxCount;
use App\Modules\Finance\Models\Expense;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class FinanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap([
            'expense' => Expense::class,
            'cashbox_count' => CashboxCount::class,
        ]);

        Event::listen(PaymentConfirmed::class, RecordCashPaymentToCashbox::class);
    }
}
