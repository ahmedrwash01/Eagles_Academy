<?php

declare(strict_types=1);

namespace App\Modules\Banners\Enums;

enum BannerState: string
{
    case Stopped = 'stopped';
    case Scheduled = 'scheduled';
    case ShownNow = 'shown_now';
    case Ended = 'ended';

    public function label(): string
    {
        return __('banners::messages.states.'.$this->value);
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::ShownNow => 'success',
            self::Scheduled => 'info',
            self::Ended => 'warning',
            self::Stopped => 'neutral',
        };
    }
}
