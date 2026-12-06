<?php

declare(strict_types=1);

namespace App\Modules\Billing\Notifications;

use App\Modules\Billing\Events\ProofReviewOverdue;
use App\Modules\Billing\Models\Payment;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\NotificationDraft;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Support\AbstractNotificationRule;

final class ProofReviewOverdueRule extends AbstractNotificationRule
{
    public function key(): string
    {
        return 'proof_review_overdue';
    }

    public function group(): string
    {
        return 'staff';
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
        return [ProofReviewOverdue::class];
    }

    public function placeholders(): array
    {
        return ['payment_id', 'hours'];
    }

    public function defaultTarget(): array
    {
        return ['type' => 'app_screen', 'value' => 'subscriptions'];
    }

    public function build(object $event): ?NotificationDraft
    {
        if (! $event instanceof ProofReviewOverdue) {
            return null;
        }

        return new NotificationDraft(
            audience: new AudienceSpec('staff_with_page', ['page' => 'subscriptions'], $event->branchId),
            params: ['payment_id' => (string) $event->paymentId, 'hours' => (string) $event->hoursWaiting],
            targetType: 'app_screen',
            targetValue: 'subscriptions',
            dedupeKey: "proof_review_overdue:{$event->proofId}",
            subjectType: Payment::class,
            subjectId: $event->paymentId,
        );
    }
}
