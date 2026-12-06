<?php

declare(strict_types=1);

namespace App\Modules\Inventory;

use App\Modules\Inventory\Models\InventoryProduct;
use App\Modules\Inventory\Pos\KitDeliveryDueProvider;
use App\Modules\Inventory\Pos\MerchandiseSaleHandler;
use App\Modules\Inventory\Services\KitStockGatewayImpl;
use App\Modules\Players\Contracts\KitStockGateway;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

final class InventoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(KitStockGateway::class, KitStockGatewayImpl::class);
        $this->app->tag([MerchandiseSaleHandler::class], 'pos.sale_handlers');
        $this->app->tag([KitDeliveryDueProvider::class], 'pos.due_providers');
    }

    public function boot(): void
    {
        Relation::morphMap([
            'inventory_product' => InventoryProduct::class,
        ]);
    }
}
