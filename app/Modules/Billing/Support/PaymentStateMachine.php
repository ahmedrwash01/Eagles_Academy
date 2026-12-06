<?php

declare(strict_types=1);

namespace App\Modules\Billing\Support;

use App\Modules\Billing\Enums\PaymentStatus;
use DomainException;

final class PaymentStateMachine
{
    public static function canTransition(PaymentStatus $from, PaymentStatus $to): bool
    {
        return match ($from) {
            PaymentStatus::Pending => in_array($to, [
                PaymentStatus::Confirmed,
                PaymentStatus::Cancelled,
            ], true),
            PaymentStatus::AwaitingProof => in_array($to, [
                PaymentStatus::UnderReview,
                PaymentStatus::Expired,
                PaymentStatus::Cancelled,
            ], true),
            PaymentStatus::UnderReview => in_array($to, [
                PaymentStatus::Confirmed,
                PaymentStatus::Rejected,
                PaymentStatus::Cancelled,
            ], true),
            PaymentStatus::Rejected => in_array($to, [
                PaymentStatus::UnderReview,
                PaymentStatus::Expired,
                PaymentStatus::Cancelled,
            ], true),
            PaymentStatus::Expired => $to === PaymentStatus::Cancelled,
            PaymentStatus::Confirmed => $to === PaymentStatus::Refunded,
            PaymentStatus::Cancelled, PaymentStatus::Refunded => false,
        };
    }

    public static function assertTransition(PaymentStatus $from, PaymentStatus $to): void
    {
        if (! self::canTransition($from, $to)) {
            throw new DomainException(__('billing::messages.errors.invalid_payment_transition', [
                'from' => $from->value,
                'to' => $to->value,
            ]));
        }
    }
}
