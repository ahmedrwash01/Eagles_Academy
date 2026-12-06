<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum FreezeReason: string
{
    case Injury = 'injury';
    case Travel = 'travel';
    case Other = 'other';

    public function labelKey(): string
    {
        return "billing::messages.freeze_reasons.{$this->value}";
    }
}
