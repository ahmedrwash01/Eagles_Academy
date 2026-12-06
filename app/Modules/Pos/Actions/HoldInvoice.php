<?php

declare(strict_types=1);

namespace App\Modules\Pos\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\DTOs\Cart;
use App\Modules\Pos\DTOs\DiscountChoice;
use App\Modules\Pos\Enums\InvoiceStatus;
use App\Modules\Pos\Exceptions\NoOpenShift;
use App\Modules\Pos\Exceptions\SaleNotAllowed;
use App\Modules\Pos\Models\PosInvoice;
use App\Modules\Pos\Models\PosShift;
use App\Modules\Pos\Services\InvoiceNumbers;
use App\Modules\Pos\Services\PosPricing;
use Illuminate\Support\Facades\DB;

final readonly class HoldInvoice
{
    public function __construct(
        private PosPricing $pricing,
        private InvoiceNumbers $numbers,
    ) {}

    public function execute(
        User $cashier,
        Cart $cart,
        ?Player $player,
        ?string $customerName,
        DiscountChoice $discount,
    ): PosInvoice {
        $shift = PosShift::query()->where('cashier_id', $cashier->id)->whereNull('closed_at')->first();
        if ($shift === null) {
            throw NoOpenShift::create();
        }

        $quote = $this->pricing->quote($cart, $player, $discount);
        if (! $quote->isValid()) {
            throw new SaleNotAllowed($quote->errors[0] ?? __('pos::messages.errors.invalid_cart'));
        }

        return DB::transaction(function () use ($shift, $cashier, $player, $customerName, $discount, $quote): PosInvoice {
            $invoice = PosInvoice::query()->create([
                'branch_id' => $shift->branch_id,
                'shift_id' => $shift->id,
                'number' => $this->numbers->next($shift->branch_id),
                'customer_type' => $player !== null ? 'player' : 'walk_in',
                'player_id' => $player?->id,
                'customer_name' => $player !== null ? $player->name : $customerName,
                'status' => InvoiceStatus::Held,
                'subtotal' => $quote->subtotal,
                'discount_type' => $quote->discountType,
                'discount_amount' => $quote->discountAmount,
                'discount_reason' => $discount->reason,
                'total' => $quote->total,
                'held_at' => now(),
                'created_by' => $cashier->id,
            ]);

            foreach ($quote->lines as $qLine) {
                $invoice->lines()->create([
                    'kind' => $qLine->kind,
                    'item_id' => $qLine->itemId,
                    'size' => $qLine->size,
                    'quantity' => $qLine->quantity,
                    'unit_price' => $qLine->unitPrice,
                    'gross_total' => $qLine->grossTotal,
                    'discount_share' => $qLine->discountShare,
                    'net_total' => $qLine->netTotal,
                    'title_ar' => $qLine->titleAr,
                    'title_en' => $qLine->titleEn,
                ]);
            }

            return $invoice->refresh();
        });
    }
}
