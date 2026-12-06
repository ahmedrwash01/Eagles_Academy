<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Inventory\Actions\AddStock;
use App\Modules\Inventory\Http\Requests\AddStockRequest;
use App\Modules\Inventory\Models\InventoryProduct;
use Illuminate\Http\RedirectResponse;

final class StockController
{
    public function store(AddStockRequest $request, AddStock $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $product = InventoryProduct::query()->findOrFail((int) $validated['product_id']);

        $action->execute(
            product: $product,
            size: isset($validated['size']) && $validated['size'] !== '' ? (int) $validated['size'] : null,
            quantity: (int) $validated['quantity'],
            userId: $user->id,
        );

        return back()->with('status', __('inventory::messages.flash.stock_added'));
    }
}
