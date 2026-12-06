<?php

declare(strict_types=1);

namespace App\Modules\Pos;

use App\Modules\Pos\Activity\PosInvoicePaidActivityRule;
use App\Modules\Pos\Activity\PosInvoiceReturnedActivityRule;
use App\Modules\Pos\Activity\PosShiftClosedActivityRule;
use App\Modules\Pos\Contracts\PlayerDueProvider;
use App\Modules\Pos\Contracts\SaleHandler;
use App\Modules\Pos\Models\PosInvoice;
use App\Modules\Pos\Models\PosShift;
use App\Modules\Pos\Notifications\PaymentReceiptRule;
use App\Modules\Pos\Services\CatalogRegistry;
use App\Modules\Pos\Services\DueRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

final class PosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CatalogRegistry::class, static function (Application $app): CatalogRegistry {
            /** @var iterable<SaleHandler> $handlers */
            $handlers = $app->tagged('pos.sale_handlers');

            return new CatalogRegistry($handlers);
        });

        $this->app->bind(DueRegistry::class, static function (Application $app): DueRegistry {
            /** @var iterable<PlayerDueProvider> $providers */
            $providers = $app->tagged('pos.due_providers');

            return new DueRegistry($providers);
        });
        $this->app->tag(PaymentReceiptRule::class, 'notifications.rules');
        $this->app->tag([
            PosInvoicePaidActivityRule::class,
            PosInvoiceReturnedActivityRule::class,
            PosShiftClosedActivityRule::class,
        ], 'activity.rules');
    }

    public function boot(): void
    {
        Relation::morphMap([
            'pos_shift' => PosShift::class,
            'pos_invoice' => PosInvoice::class,
        ]);
    }
}
