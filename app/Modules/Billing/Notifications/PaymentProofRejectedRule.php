<?php

declare(strict_types=1);

namespace App\Modules\Billing\Notifications;

use App\Modules\Billing\Events\PaymentProofRejected;
use App\Modules\Billing\Models\Payment;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;

final class PaymentProofRejectedRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'payment_proof_rejected';
    }

    public function group(): string
    {
        return 'primary';
    }

    public function order(): int
    {
        return 6;
    }

    public function type(): NotificationType
    {
        return NotificationType::Payment;
    }

    public function events(): array
    {
        return [PaymentProofRejected::class];
    }

    public function placeholders(): array
    {
        return ['player', 'amount', 'reason'];
    }

    public function defaultTarget(): array
    {
        return ['type' => 'app_screen', 'value' => 'subscriptions'];
    }

    public function build(object $event): ?NotificationDraft
    {
        if (! $event instanceof PaymentProofRejected || $event->playerId === null) {
            return null;
        }

        $payment = Payment::withoutBranchScope()->with('player:id,name,branch_id')->find($event->paymentId);
        if ($payment === null || $payment->player === null) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('guardians_of_players', ['player_ids' => [$payment->player_id]], $payment->branch_id),
            params: ['player' => $payment->player->name, 'amount' => (string) $payment->amount, 'reason' => $event->reason],
            targetType: 'app_screen',
            targetValue: 'subscriptions',
            dedupeKey: "payment_proof_rejected:{$event->proofId}",
            subjectType: Payment::class,
            subjectId: $payment->id,
        );
    }
}
