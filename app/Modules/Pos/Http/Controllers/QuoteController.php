<?php

declare(strict_types=1);

namespace App\Modules\Pos\Http\Controllers;

use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\DTOs\Cart;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DiscountChoice;
use App\Modules\Pos\Enums\DiscountType;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Http\Requests\QuoteRequest;
use App\Modules\Pos\Services\PosPricing;
use Illuminate\Http\JsonResponse;

final class QuoteController
{
    public function __invoke(QuoteRequest $request, PosPricing $pricing): JsonResponse
    {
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

        $method = isset($validated['payment_method']) ? PaymentMethod::from((string) $validated['payment_method']) : null;
        $received = isset($validated['amount_received']) ? (string) $validated['amount_received'] : null;

        return response()->json($pricing->quote(new Cart($lines), $player, $discount, $method, $received));
    }
}
