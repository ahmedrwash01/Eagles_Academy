<?php

declare(strict_types=1);

namespace App\Modules\Pos\Notifications;

use App\Modules\Billing\Events\PaymentConfirmed;
use App\Modules\Billing\Models\Payment;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;
use App\Modules\Pos\Events\PosInvoicePaid;
use App\Modules\Pos\Models\PosInvoice;

final class PaymentReceiptRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'receipt';
    }

    public function group(): string
    {
        return 'primary';
    }

    public function order(): int
    {
        return 8;
    }

    public function type(): NotificationType
    {
        return NotificationType::Payment;
    }

    public function events(): array
    {
        return [PosInvoicePaid::class, PaymentConfirmed::class];
    }

    public function placeholders(): array
    {
        return ['amount', 'reference'];
    }

    public function defaultTarget(): array
    {
        return ['type' => 'app_screen', 'value' => 'subscriptions'];
    }

    public function build(object $event): ?NotificationDraft
    {
        if ($event instanceof PosInvoicePaid) {
            $invoice = PosInvoice::withoutBranchScope()->find($event->invoiceId);
            if ($invoice === null || $invoice->player_id === null) {
                return null;
            }

            return new NotificationDraft(
                audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$invoice->player_id]], $invoice->branch_id),
                params: ['amount' => (string) $invoice->total, 'reference' => $invoice->number],
                targetType: 'app_screen',
                targetValue: 'subscriptions',
                dedupeKey: "receipt:invoice:{$invoice->id}",
            );
        }

        if ($event instanceof PaymentConfirmed) {
            if ($event->playerId === null) {
                return null;
            }
            $payment = Payment::withoutBranchScope()->find($event->paymentId);
            if ($payment === null || $payment->pos_invoice_id !== null) {
                return null;
            }

            return new NotificationDraft(
                audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$event->playerId]], $event->branchId),
                params: ['amount' => (string) $payment->amount, 'reference' => (string) ($payment->reference ?? $payment->id)],
                targetType: 'app_screen',
                targetValue: 'subscriptions',
                dedupeKey: "receipt:payment:{$payment->id}",
            );
        }

        return null;
    }
}
