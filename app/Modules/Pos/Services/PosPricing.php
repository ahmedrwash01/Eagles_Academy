<?php

declare(strict_types=1);

namespace App\Modules\Pos\Services;

use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Services\BillingRulesProvider;
use App\Modules\Billing\Services\SiblingDiscount;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\DTOs\Cart;
use App\Modules\Pos\DTOs\DiscountChoice;
use App\Modules\Pos\DTOs\Quote;
use App\Modules\Pos\Enums\DiscountType;
use App\Modules\Pos\Enums\SaleKind;

final readonly class PosPricing
{
    public function __construct(
        private CatalogRegistry $catalog,
        private DiscountAllocator $allocator,
        private SiblingDiscount $siblingDiscount,
        private BillingRulesProvider $rulesProvider,
    ) {}

    public function quote(
        Cart $cart,
        ?Player $player,
        DiscountChoice $discount,
        ?PaymentMethod $method = null,
        ?string $received = null,
    ): Quote {
        $errors = [];
        $quoted = [];
        $seenDues = [];
        $subtotalCents = 0;
        $planCents = 0;

        foreach ($cart->lines as $cartLine) {
            $handler = $this->catalog->handler($cartLine->kind);
            if ($player === null && ! $handler->allowsWalkIn()) {
                $errors[] = __('pos::messages.errors.customer_required');
            }
            if (in_array($cartLine->kind, [SaleKind::SubscriptionDue, SaleKind::PendingPayment], true)) {
                $dueKey = $cartLine->kind->value.':'.$cartLine->itemId;
                if (isset($seenDues[$dueKey])) {
                    $errors[] = __('pos::messages.errors.duplicate_due');
                }
                $seenDues[$dueKey] = true;
            }

            $qLine = $handler->quote($cartLine, $player);
            foreach ($qLine->errors as $err) {
                $errors[] = $err;
            }
            $quoted[] = $qLine;
            $lineCents = (int) round(((float) $qLine->grossTotal) * 100);
            $subtotalCents += $lineCents;
            if ($qLine->eligibleForSiblingDiscount) {
                $planCents += $lineCents;
            }
        }

        $siblingPercent = $this->rulesProvider->get()->siblingDiscountPercent;
        $siblingEligible = $player !== null && $planCents > 0
            && ((float) $this->siblingDiscount->forPlayer($player, number_format($planCents / 100, 2, '.', ''))['discount']) > 0;

        $discountCents = 0;
        if ($discount->type === DiscountType::Sibling) {
            if (! $siblingEligible) {
                $errors[] = __('pos::messages.errors.sibling_not_eligible');
            } else {
                $discountCents = (int) round($planCents * ($siblingPercent / 100));
            }
        } elseif ($discount->type === DiscountType::Manual) {
            $discountCents = (int) round(((float) $discount->manualAmount) * 100);
            if ($discountCents < 0 || $discountCents > $subtotalCents) {
                $errors[] = __('pos::messages.errors.manual_discount_range');
            } elseif ($discountCents > 0 && trim((string) $discount->reason) === '') {
                $errors[] = __('pos::messages.errors.manual_discount_reason');
            }
        }

        $discountStr = number_format(max(0, $discountCents) / 100, 2, '.', '');
        $eligibleGross = array_map(static fn ($l): string => ($discount->type === DiscountType::Sibling && ! $l->eligibleForSiblingDiscount) ? '0.00' : $l->grossTotal, $quoted);
        $shares = $this->allocator->split($eligibleGross, $discountStr);

        $finalLines = [];
        foreach ($quoted as $idx => $qLine) {
            $share = $shares[$idx] ?? '0.00';
            $net = number_format(max(0, ((float) $qLine->grossTotal) - ((float) $share)), 2, '.', '');
            $finalLines[] = $qLine->withDiscount($share, $net);
        }

        $totalCents = max(0, $subtotalCents - $discountCents);
        $change = null;
        if ($method === PaymentMethod::Cash) {
            $receivedCents = $received !== null && $received !== '' ? (int) round(((float) $received) * 100) : 0;
            if ($receivedCents < $totalCents) {
                $errors[] = __('pos::messages.errors.insufficient_cash');
            } else {
                $change = number_format(($receivedCents - $totalCents) / 100, 2, '.', '');
            }
        }

        return new Quote(
            lines: $finalLines,
            subtotal: number_format($subtotalCents / 100, 2, '.', ''),
            discountType: $discount->type,
            discountAmount: $discountStr,
            total: number_format($totalCents / 100, 2, '.', ''),
            changeGiven: $change,
            siblingEligible: $siblingEligible,
            siblingPercent: $siblingPercent,
            errors: array_values(array_unique($errors)),
        );
    }
}
