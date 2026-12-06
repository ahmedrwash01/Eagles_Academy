<?php

declare(strict_types=1);

namespace App\Modules\Billing\Pos;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Contracts\PlayerDueProvider;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DueItem;
use App\Modules\Pos\Enums\SaleKind;
use Illuminate\Database\Eloquent\Builder;

final readonly class SubscriptionDueProvider implements PlayerDueProvider
{
    public function __construct(private SubscriptionRules $rules) {}

    public function dues(Player $player): array
    {
        $subs = Subscription::query()
            ->with('plan')
            ->where('player_id', $player->id)
            ->where('status', SubscriptionStatus::Unpaid)
            ->whereDoesntHave('payment', static fn (Builder $q): Builder => $q->where('status', PaymentStatus::Pending))
            ->orderBy('due_on')
            ->get();

        $items = [];
        foreach ($subs as $sub) {
            $isLate = $this->rules->isLate($sub);
            $items[] = new DueItem(
                title: $sub->plan->name.' ('.$sub->period_start->format('M Y').')',
                subtitle: $sub->due_on->format('Y-m-d'),
                amount: (string) $sub->amount,
                badge: $isLate ? __('billing::messages.display.late') : __('billing::messages.display.not_paid'),
                badgeVariant: $isLate ? 'soft-red' : 'warning',
                action: 'add_to_invoice',
                cartLine: new CartLine(SaleKind::SubscriptionDue, $sub->id),
            );
        }

        return $items;
    }
}
