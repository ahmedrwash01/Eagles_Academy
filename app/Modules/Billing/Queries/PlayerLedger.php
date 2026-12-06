<?php

declare(strict_types=1);

namespace App\Modules\Billing\Queries;

use App\Modules\Billing\Contracts\PlayerLedgerContributor;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Players\Models\Player;
use App\Modules\Shared\Support\Format;
use App\Modules\Shared\Support\Locale;
use Carbon\CarbonImmutable;

final readonly class PlayerLedger
{
    /** @param iterable<PlayerLedgerContributor> $contributors */
    public function __construct(
        private SubscriptionRules $rules,
        private iterable $contributors = [],
    ) {}

    /**
     * @return array{
     *     totalPaid: string,
     *     entries: list<array{title: string, dateLabel: string, methodLabel: ?string, amountLabel: string, statusLabel: string, badgeVariant: string}>
     * }
     */
    public function forPlayer(Player $player, int $limit = 10): array
    {
        $totalPaid = (string) Payment::query()
            ->where('player_id', $player->id)
            ->where('status', PaymentStatus::Confirmed)
            ->sum('amount');

        $payments = Payment::query()
            ->where('player_id', $player->id)
            ->whereIn('status', [PaymentStatus::Confirmed, PaymentStatus::Refunded])
            ->latest('paid_at')
            ->latest('id')
            ->limit($limit)
            ->get();

        $linkedSubs = Subscription::query()
            ->with('plan:id,name_ar,name_en')
            ->whereIn('payment_id', $payments->pluck('id'))
            ->get()
            ->keyBy('payment_id');

        $unpaidSubs = Subscription::query()
            ->with('plan:id,name_ar,name_en')
            ->where('player_id', $player->id)
            ->where('status', SubscriptionStatus::Unpaid)
            ->orderByDesc('due_on')
            ->limit($limit)
            ->get();

        $rows = [];
        foreach ($payments as $payment) {
            $sub = $linkedSubs->get($payment->id);
            $date = $payment->paid_at ?? $payment->created_at ?? now();
            $isRefunded = $payment->status === PaymentStatus::Refunded;

            $rows[] = [
                'sortAt' => $date->getTimestamp(),
                'title' => $this->paymentTitle($payment, $sub),
                'dateLabel' => Format::date($date),
                'methodLabel' => __("billing::messages.methods.{$payment->method->value}"),
                'amountLabel' => Format::money($payment->amount),
                'statusLabel' => __($isRefunded ? 'billing::messages.ledger.refunded' : 'billing::messages.ledger.paid'),
                'badgeVariant' => $isRefunded ? 'neutral' : 'success',
            ];
        }

        foreach ($unpaidSubs as $sub) {
            $isLate = $this->rules->isLate($sub);
            $rows[] = [
                'sortAt' => $sub->due_on->getTimestamp(),
                'title' => $this->subscriptionTitle($sub),
                'dateLabel' => Format::date($sub->due_on),
                'methodLabel' => null,
                'amountLabel' => Format::money($sub->amount),
                'statusLabel' => __($isLate ? 'billing::messages.ledger.late' : 'billing::messages.ledger.unpaid'),
                'badgeVariant' => $isLate ? 'soft-red' : 'warning',
            ];
        }

        foreach ($this->contributors as $contributor) {
            foreach ($contributor->entries($player) as $entry) {
                $rows[] = $entry;
            }
        }

        usort($rows, fn (array $a, array $b): int => $b['sortAt'] <=> $a['sortAt']);

        $entries = array_map(
            fn (array $row): array => [
                'title' => $row['title'],
                'dateLabel' => $row['dateLabel'],
                'methodLabel' => $row['methodLabel'],
                'amountLabel' => $row['amountLabel'],
                'statusLabel' => $row['statusLabel'],
                'badgeVariant' => $row['badgeVariant'],
            ],
            array_slice($rows, 0, $limit),
        );

        return [
            'totalPaid' => Format::money($totalPaid),
            'entries' => $entries,
        ];
    }

    private function paymentTitle(Payment $payment, ?Subscription $sub): string
    {
        if ($sub instanceof Subscription) {
            return $this->subscriptionTitle($sub);
        }

        if ($payment->description !== null && $payment->description !== '') {
            return $payment->description;
        }

        return __("billing::messages.purposes.{$payment->purpose->value}");
    }

    private function subscriptionTitle(Subscription $sub): string
    {
        $month = CarbonImmutable::instance($sub->period_start)
            ->locale(Locale::current())
            ->translatedFormat('F');

        return __('billing::messages.ledger.subscription_title', [
            'month' => $month,
            'plan' => $sub->plan->name ?? '',
        ]);
    }
}
