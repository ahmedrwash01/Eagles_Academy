<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Widgets;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Queries\LateSubscriptions;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Dashboard\Contracts\DashboardWidget;
use App\Modules\Dashboard\Enums\WidgetSlot;
use App\Modules\Shared\Support\Format;

final readonly class LateSubscriptionsWidget implements DashboardWidget
{
    public function __construct(
        private LateSubscriptions $lateSubscriptions,
        private SubscriptionRules $rules,
    ) {}

    public function key(): string
    {
        return 'late-subscriptions';
    }

    public function page(): PageKey
    {
        return PageKey::Subscriptions;
    }

    public function slot(): WidgetSlot
    {
        return WidgetSlot::Secondary;
    }

    public function order(): int
    {
        return 20;
    }

    public function view(): string
    {
        return 'dashboard::widgets.late-subscriptions';
    }

    public function data(): array
    {
        $items = $this->lateSubscriptions->latest(4)->map(fn (Subscription $sub): array => [
            'subscription' => $sub,
            'daysLate' => $this->rules->daysLate($sub),
            'amountFormatted' => Format::money($sub->amount),
            'cooldownActive' => $sub->last_reminded_at !== null && $sub->last_reminded_at->gt(now()->subHours(24)),
        ]);

        return [
            'items' => $items,
            'totalLate' => $this->lateSubscriptions->count(),
        ];
    }
}
