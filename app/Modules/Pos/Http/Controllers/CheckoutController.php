<?php

declare(strict_types=1);

namespace App\Modules\Pos\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Actions\CompleteSale;
use App\Modules\Pos\DTOs\Cart;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DiscountChoice;
use App\Modules\Pos\Enums\DiscountType;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Exceptions\NoOpenShift;
use App\Modules\Pos\Exceptions\SaleNotAllowed;
use App\Modules\Pos\Http\Requests\CheckoutRequest;
use App\Modules\Pos\Models\PosInvoice;
use Illuminate\Http\JsonResponse;

final class CheckoutController
{
    public function __invoke(CheckoutRequest $request, CompleteSale $completeSale): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $player = isset($validated['player_id']) ? Player::query()->find((int) $validated['player_id']) : null;
        $held = isset($validated['held_invoice_id']) ? PosInvoice::query()->find((int) $validated['held_invoice_id']) : null;

        $lines = array_map(
            static fn (array $row): CartLine => new CartLine(
                kind: SaleKind::from((string) $row['kind']),
                itemId: (int) $row['item_id'],
                size: isset($row['size']) ? (int) $row['size'] : null,
                quantity: (int) $row['quantity'],
            ),
            $validated['lines'],
        );

        $discount = new DiscountChoice(
            type: DiscountType::from((string) $validated['discount_type']),
            manualAmount: (string) ($validated['discount_amount'] ?? '0.00'),
            reason: $validated['discount_reason'] ?? null,
        );

        try {
            $invoice = $completeSale->execute(
                cashier: $user,
                cart: new Cart($lines),
                player: $player,
                customerName: $validated['customer_name'] ?? null,
                discount: $discount,
                method: PaymentMethod::from((string) $validated['payment_method']),
                received: isset($validated['amount_received']) ? (string) $validated['amount_received'] : null,
                heldInvoice: $held,
                paymentAccountId: isset($validated['payment_account_id']) ? (int) $validated['payment_account_id'] : null,
            );
        } catch (NoOpenShift|SaleNotAllowed $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'invoice_id' => $invoice->id,
            'number' => $invoice->number,
            'receipt_url' => route('pos.invoices.receipt', $invoice),
        ]);
    }
}
