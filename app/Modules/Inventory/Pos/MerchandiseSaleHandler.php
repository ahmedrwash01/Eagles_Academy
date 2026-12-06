<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Pos;

use App\Modules\Academy\Models\Branch;
use App\Modules\Billing\Actions\ConfirmPayment;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Models\Payment;
use App\Modules\Inventory\Enums\MovementReason;
use App\Modules\Inventory\Enums\ProductCategory;
use App\Modules\Inventory\Models\InventoryProduct;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Inventory\Services\StockAlerts;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Contracts\SaleHandler;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\CatalogItem;
use App\Modules\Pos\DTOs\QuotedLine;
use App\Modules\Pos\DTOs\SaleContext;
use App\Modules\Pos\Enums\CatalogCategory;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Models\PosInvoiceLine;
use Illuminate\Support\Collection;

final readonly class MerchandiseSaleHandler implements SaleHandler
{
    public function __construct(
        private InventoryService $inventory,
        private StockAlerts $alerts,
        private RecordPayment $recordPayment,
        private ConfirmPayment $confirmPayment,
    ) {}

    public function kind(): SaleKind
    {
        return SaleKind::Merchandise;
    }

    public function category(): CatalogCategory
    {
        return CatalogCategory::Clothing;
    }

    public function catalog(Branch $branch): Collection
    {
        return InventoryProduct::withoutBranchScope()
            ->where('branch_id', $branch->id)->where('is_active', true)->with('stockLevels')
            ->orderBy('category')->orderBy('id')->get()
            ->map(function (InventoryProduct $product): CatalogItem {
                $total = (int) $product->stockLevels->sum('quantity');
                $sizes = $product->has_sizes
                    ? $product->stockLevels->sortBy('size')->map(static fn ($l): array => ['size' => (int) $l->size, 'quantity' => $l->quantity])->values()->all()
                    : [];

                return new CatalogItem(
                    kind: SaleKind::Merchandise,
                    category: $product->category === ProductCategory::Clothing ? CatalogCategory::Clothing : CatalogCategory::Equipment,
                    itemId: $product->id,
                    name: $product->name,
                    subtitle: __($product->category->labelKey()),
                    price: (string) $product->price,
                    tag: __('pos::messages.catalog.stock', ['count' => $total]),
                    tagDanger: $this->alerts->forProduct($product) !== [],
                    hasSizes: $product->has_sizes,
                    sizes: $sizes,
                    allowsWalkIn: true,
                );
            });
    }

    public function quote(CartLine $line, ?Player $player): QuotedLine
    {
        $product = InventoryProduct::withoutBranchScope()->with('stockLevels')->find($line->itemId);
        if ($product === null || ! $product->is_active || $line->quantity < 1) {
            return new QuotedLine($line->kind, $line->itemId, $line->size, $line->quantity, '0.00', '0.00', '', '', errors: [__('pos::messages.errors.invalid_item')]);
        }

        $errors = [];
        $targetSize = $product->has_sizes ? $line->size : null;
        if ($product->has_sizes && $targetSize === null) {
            $errors[] = __('inventory::messages.errors.size_required', ['name' => $product->name]);
        } else {
            $level = $product->stockLevels->firstWhere('size', $targetSize);
            if ($level === null || $level->quantity < $line->quantity) {
                $errors[] = $targetSize !== null
                    ? __('inventory::messages.errors.insufficient_sized', ['name' => $product->name, 'size' => $targetSize])
                    : __('inventory::messages.errors.insufficient', ['name' => $product->name]);
            }
        }

        $gross = number_format(((float) $product->price) * $line->quantity, 2, '.', '');

        return new QuotedLine($line->kind, $product->id, $targetSize, $line->quantity, (string) $product->price, $gross, $product->name_ar, $product->name_en, netTotal: $gross, errors: $errors);
    }

    public function settle(PosInvoiceLine $line, SaleContext $context): Payment
    {
        $product = InventoryProduct::withoutBranchScope()->findOrFail((int) $line->item_id);
        $payment = $this->recordPayment->execute(PaymentPurpose::Merchandise, (string) $line->net_total, $context->method, PaymentSource::Pos, $context->player, description: $product->name);
        $payment->forceFill(['pos_invoice_id' => $context->invoice->id])->save();
        $this->confirmPayment->execute($payment, $context->cashierId);
        $this->inventory->issue($product, $line->size, $line->quantity, MovementReason::Sale, $context->invoice, $context->cashierId);

        $kitDeliveryId = null;
        if ($context->player !== null && $product->kit_item !== null) {
            $delivery = KitDelivery::query()->where('player_id', $context->player->id)->where('item', $product->kit_item)->whereNull('delivered_at')->first();
            if ($delivery !== null) {
                $delivery->forceFill(['delivered_at' => now()])->save();
                $kitDeliveryId = $delivery->id;
            }
        }

        $line->forceFill(['meta' => ['kit_delivery_id' => $kitDeliveryId], 'payment_id' => $payment->id])->save();

        return $payment->refresh();
    }

    public function reverse(PosInvoiceLine $line): void
    {
        $product = InventoryProduct::withoutBranchScope()->find((int) $line->item_id);
        if ($product !== null) {
            $line->loadMissing('invoice');
            $this->inventory->restock($product, $line->size, $line->quantity, MovementReason::Return, $line->invoice, (int) auth()->id());
        }
        $kitDeliveryId = $line->meta['kit_delivery_id'] ?? null;
        if ($kitDeliveryId !== null) {
            KitDelivery::query()->whereKey($kitDeliveryId)->update(['delivered_at' => null]);
        }
    }

    public function allowsWalkIn(): bool
    {
        return true;
    }

    public function isReturnable(): bool
    {
        return true;
    }
}
