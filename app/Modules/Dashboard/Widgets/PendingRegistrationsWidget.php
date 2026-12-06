<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Widgets;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Dashboard\Contracts\DashboardWidget;
use App\Modules\Dashboard\Enums\WidgetSlot;
use App\Modules\Players\Queries\PlayerSummary;

final readonly class PendingRegistrationsWidget implements DashboardWidget
{
    public function __construct(
        private PlayerSummary $players,
    ) {}

    public function key(): string
    {
        return 'pending-registrations';
    }

    public function page(): PageKey
    {
        return PageKey::Players;
    }

    public function slot(): WidgetSlot
    {
        return WidgetSlot::Secondary;
    }

    public function order(): int
    {
        return 10;
    }

    public function view(): string
    {
        return 'dashboard::widgets.pending-registrations';
    }

    public function data(): array
    {
        $items = $this->players->pendingLatest(4)->map(function (array $row): array {
            /** @var Payment|null $payment */
            $payment = $row['payment'];

            return [
                'player' => $row['player'],
                'age' => $row['player']->birth_date->age,
                'paymentState' => $this->paymentState($payment),
                'paymentId' => $payment?->id,
            ];
        });

        return [
            'items' => $items,
            'totalPending' => $this->players->pendingCount(),
        ];
    }

    private function paymentState(?Payment $payment): string
    {
        if ($payment === null) {
            return 'unpaid';
        }

        return match ($payment->status) {
            PaymentStatus::UnderReview => 'under_review',
            PaymentStatus::AwaitingProof => 'awaiting_proof',
            PaymentStatus::Rejected => 'proof_rejected',
            PaymentStatus::Pending => 'cash_academy',
            PaymentStatus::Confirmed => 'paid',
            default => 'unpaid',
        };
    }
}
