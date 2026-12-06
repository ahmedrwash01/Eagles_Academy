<?php

declare(strict_types=1);

namespace App\Modules\Billing\Exceptions;

use DomainException;

final class FreezeNotAllowed extends DomainException
{
    public static function notActive(): self
    {
        return new self(__('billing::messages.errors.freeze_not_active'));
    }

    public static function noCurrentSubscription(): self
    {
        return new self(__('billing::messages.errors.freeze_no_subscription'));
    }

    public static function exceedsMaxDays(int $max): self
    {
        return new self(__('billing::messages.errors.freeze_max_days', ['max' => $max]));
    }

    public static function seasonLimitReached(int $limit): self
    {
        return new self(__('billing::messages.errors.freeze_season_limit', ['limit' => $limit]));
    }

    public static function notFrozen(): self
    {
        return new self(__('billing::messages.errors.freeze_not_frozen'));
    }
}
