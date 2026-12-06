<?php

declare(strict_types=1);

namespace App\Modules\Pos\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\DTOs\Cart;
use App\Modules\Pos\DTOs\DiscountChoice;
use App\Modules\Pos\DTOs\SaleContext;
use App\Modules\Pos\Enums\InvoiceStatus;
use App\Modules\Pos\Events\PosInvoicePaid;
use App\Modules\Pos\Exceptions\NoOpenShift;
use App\Modules\Pos\Exceptions\SaleNotAllowed;
use App\Modules\Pos\Models\PosInvoice;
use App\Modules\Pos\Models\PosInvoiceLine;
use App\Modules\Pos\Models\PosShift;
use App\Modules\Pos\Services\CatalogRegistry;
use App\Modules\Pos\Services\InvoiceNumbers;
use App\Modules\Pos\Services\PosPricing;
use Illuminate\Support\Facades\DB;

final readonly class CompleteSale
{
    public function __construct(
        private PosPricing $pricing,
        private CatalogRegistry $catalog,
        private InvoiceNumbers $numbers,
    ) {}

    public function execute(
        User $cashier,
        Cart $cart,
        ?Player $player,
        ?string $customerName,
        DiscountChoice $discount,
        PaymentMethod $method,
        ?string $received = null,
        ?PosInvoice $heldInvoice = null,
        ?int $paymentAccountId = null,
    ): PosInvoice {
        $shift = PosShift::query()->where('cashier_id', $cashier->id)->whereNull('closed_at')->first();
        if ($shift === null) {
            throw NoOpenShift::create();
        }

        $accountId = null;
        if ($method->requiresAccount()) {
            $account = $paymentAccountId !== null ? PaymentAccount::query()->find($paymentAccountId) : null;
            if ($account === null || ! $account->is_active || $account->type->value !== $method->value || ($account->branch_id !== null && $account->branch_id !== $shift->branch_id)) {
                throw new SaleNotAllowed(__('billing::messages.errors.invalid_payment_account'));
            }
            $accountId = $account->id;
        }

        $quote = $this->pricing->quote($cart, $player, $discount, $method, $received);
        if (! $quote->isValid()) {
            throw new SaleNotAllowed($quote->errors[0] ?? __('pos::messages.errors.invalid_cart'));
        }

        $invoice = DB::transaction(function () use ($shift, $cashier, $player, $customerName, $discount, $method, $accountId, $received, $quote, $heldInvoice): PosInvoice {
            $attrs = [
                'branch_id' => $shift->branch_id,
                'shift_id' => $shift->id,
                'number' => $heldInvoice !== null ? $heldInvoice->number : $this->numbers->next($shift->branch_id),
                'customer_type' => $player !== null ? 'player' : 'walk_in',
                'player_id' => $player?->id,
                'customer_name' => $player !== null ? $player->name : $customerName,
                'status' => InvoiceStatus::Paid,
                'subtotal' => $quote->subtotal,
                'discount_type' => $quote->discountType,
                'discount_amount' => $quote->discountAmount,
                'discount_reason' => $discount->reason,
                'total' => $quote->total,
                'payment_method' => $method,
                'payment_account_id' => $accountId,
                'amount_received' => $method === PaymentMethod::Cash ? number_format((float) $received, 2, '.', '') : null,
                'change_given' => $quote->changeGiven,
                'paid_at' => now(),
                'created_by' => $cashier->id,
            ];

            if ($heldInvoice !== null) {
                $heldInvoice->lines()->delete();
                $heldInvoice->forceFill($attrs)->save();
                $invoice = $heldInvoice->refresh();
            } else {
                $invoice = PosInvoice::query()->create($attrs);
            }

            $context = new SaleContext($invoice, $method, $cashier->id, $player);
            foreach ($quote->lines as $qLine) {
                /** @var PosInvoiceLine $line */
                $line = $invoice->lines()->create([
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
                $this->catalog->handler($qLine->kind)->settle($line, $context);
            }

            return $invoice->refresh();
        });

        PosInvoicePaid::dispatch($invoice->id, $invoice->branch_id, $invoice->shift_id, (string) $invoice->total);

        return $invoice;
    }
}
