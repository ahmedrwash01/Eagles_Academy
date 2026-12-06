<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

enum NotificationStatus: string
{
    case Scheduled = 'scheduled';
    case Queued = 'queued';
    case Sending = 'sending';
    case Sent = 'sent';
    case Cancelled = 'cancelled';
    case Failed = 'failed';

    public function label(): string
    {
        return __('notifications::messages.statuses.'.$this->value);
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Sent => 'success',
            self::Scheduled => 'info',
            self::Queued, self::Sending => 'warning',
            self::Failed => 'danger',
            self::Cancelled => 'neutral',
        };
    }
}
