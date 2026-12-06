<?php

declare(strict_types=1);

namespace App\Modules\Players\Enums;

enum TransferType: string
{
    case Joined = 'joined';
    case TeamChange = 'team_change';
    case Promotion = 'promotion';
    case Other = 'other';

    public function labelKey(): string
    {
        return "players::messages.transfer_types.{$this->value}";
    }
}
