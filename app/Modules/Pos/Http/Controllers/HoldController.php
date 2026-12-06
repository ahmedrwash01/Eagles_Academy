<?php

declare(strict_types=1);

namespace App\Modules\Pos\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Actions\HoldInvoice;
use App\Modules\Pos\DTOs\Cart;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DiscountChoice;
use App\Modules\Pos\Enums\DiscountType;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Exceptions\NoOpenShift;
use App\Modules\Pos\Exceptions\SaleNotAllowed;
use App\Modules\Pos\Http\Requests\QuoteRequest;
use Illuminate\Http\JsonResponse;

final class HoldController
{
    public function __invoke(QuoteRequest $request, HoldInvoice $holdInvoice): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $player = isset($validated['player_id']) ? Player::query()->find((int) $validated['player_id']) : null;

        $lines = array_map(
            static fn (array $row): CartLine => new CartLine(
                kind: SaleKind::from((string) $row['kind']),
                itemId: (int) $row['item_id'],
                size: isset($row['size']) ? (int) $row['size'] : null,
                quantity: (int) $row['quantity'],
            ),
            $validated['lines'] ?? [],
        );

        $discount = new DiscountChoice(
            type: isset($validated['discount_type']) ? DiscountType::from((string) $validated['discount_type']) : DiscountType::None,
            manualAmount: (string) ($validated['discount_amount'] ?? '0.00'),
            reason: $validated['discount_reason'] ?? null,
        );

        try {
            $invoice = $holdInvoice->execute($user, new Cart($lines), $player, $request->string('customer_name')->toString() ?: null, $discount);
        } catch (NoOpenShift|SaleNotAllowed $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'invoice_id' => $invoice->id,
            'number' => $invoice->number,
            'redirect_url' => route('pos.index'),
        ]);
    }
}
