<?php

declare(strict_types=1);

namespace App\Modules\Training\Enums;

enum PitchFormat: string
{
    case FiveByFive = '5x5';
    case SevenBySeven = '7x7';
    case ElevenByEleven = '11x11';

    public function label(): string
    {
        return $this->value;
    }
}
