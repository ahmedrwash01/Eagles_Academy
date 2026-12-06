<?php

declare(strict_types=1);

namespace App\Modules\Players\Enums;

enum Position: string
{
    case Goalkeeper = 'goalkeeper';
    case Defender = 'defender';
    case Midfielder = 'midfielder';
    case Winger = 'winger';
    case Striker = 'striker';

    public function labelKey(): string
    {
        return "players::messages.positions.{$this->value}";
    }
}
