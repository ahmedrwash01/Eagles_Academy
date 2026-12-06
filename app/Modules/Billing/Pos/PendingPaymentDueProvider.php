<?php

declare(strict_types=1);

namespace App\Modules\Billing\Pos;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Contracts\PlayerDueProvider;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DueItem;
use App\Modules\Pos\Enums\SaleKind;

final class PendingPaymentDueProvider implements PlayerDueProvider
{
    public function dues(Player $player): array
    {
        $payments = Payment::withoutBranchScope()
            ->with('plan')
            ->where('player_id', $player->id)
            ->where('status', PaymentStatus::Pending)
            ->orderBy('id')
            ->get();

        $items = [];
        foreach ($payments as $p) {
            $items[] = new DueItem(
                title: __($p->purpose->labelKey()).($p->plan ? ' - '.$p->plan->name : ''),
                subtitle: __($p->method->labelKey()),
                amount: (string) $p->amount,
                badge: __($p->method->labelKey()),
                badgeVariant: 'warning',
                action: 'add_to_invoice',
                cartLine: new CartLine(SaleKind::PendingPayment, $p->id),
            );
        }

        return $items;
    }
}
