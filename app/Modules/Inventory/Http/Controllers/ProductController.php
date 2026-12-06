<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Inventory\Actions\CreateProduct;
use App\Modules\Inventory\Actions\UpdateProduct;
use App\Modules\Inventory\Enums\ProductCategory;
use App\Modules\Inventory\Http\Requests\StoreProductRequest;
use App\Modules\Inventory\Http\Requests\UpdateProductRequest;
use App\Modules\Inventory\Models\InventoryProduct;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class ProductController
{
    public function create(SettingsRepository $settings): View
    {
        return view('inventory::products.create', [
            'categories' => ProductCategory::cases(),
            'kitItems' => KitItem::cases(),
            'kitSizes' => $settings->intList(SettingKey::KitSizes),
        ]);
    }

    public function store(StoreProductRequest $request, CreateProduct $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $action->execute(
            nameAr: (string) $validated['name_ar'],
            nameEn: (string) $validated['name_en'],
            category: ProductCategory::from((string) $validated['category']),
            price: (string) $validated['price'],
            hasSizes: $request->boolean('has_sizes'),
            kitItem: isset($validated['kit_item']) && $validated['kit_item'] !== '' ? KitItem::from((string) $validated['kit_item']) : null,
            lowStockThreshold: (int) $validated['low_stock_threshold'],
            isActive: $request->boolean('is_active', true),
            quantitiesBySize: array_map('intval', $validated['quantities'] ?? []),
            flatQuantity: (int) ($validated['flat_quantity'] ?? 0),
            userId: $user->id,
        );

        return to_route('pos.shift.show')->with('status', __('inventory::messages.flash.product_created'));
    }

    public function edit(InventoryProduct $product, SettingsRepository $settings): View
    {
        return view('inventory::products.edit', [
            'product' => $product->load('stockLevels'),
            'categories' => ProductCategory::cases(),
            'kitItems' => KitItem::cases(),
            'kitSizes' => $settings->intList(SettingKey::KitSizes),
        ]);
    }

    public function update(UpdateProductRequest $request, InventoryProduct $product, UpdateProduct $action): RedirectResponse
    {
        $validated = $request->validated();

        $action->execute(
            product: $product,
            nameAr: (string) $validated['name_ar'],
            nameEn: (string) $validated['name_en'],
            category: ProductCategory::from((string) $validated['category']),
            price: (string) $validated['price'],
            hasSizes: $request->boolean('has_sizes'),
            kitItem: isset($validated['kit_item']) && $validated['kit_item'] !== '' ? KitItem::from((string) $validated['kit_item']) : null,
            lowStockThreshold: (int) $validated['low_stock_threshold'],
            isActive: $request->boolean('is_active'),
        );

        return to_route('pos.shift.show')->with('status', __('inventory::messages.flash.product_updated'));
    }
}
