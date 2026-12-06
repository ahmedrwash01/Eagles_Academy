<?php

declare(strict_types=1);

namespace App\Modules\Billing\Exceptions;

use DomainException;

final class PaymentNotConfirmable extends DomainException
{
    public static function notPending(): self
    {
        return new self(__('billing::messages.errors.payment_not_pending'));
    }

    public static function expired(): self
    {
        return new self(__('billing::messages.errors.payment_expired'));
    }
}
