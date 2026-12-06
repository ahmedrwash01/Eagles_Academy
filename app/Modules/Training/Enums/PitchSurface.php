<?php

declare(strict_types=1);

namespace App\Modules\Training\Enums;

enum PitchSurface: string
{
    case ArtificialTurf = 'artificial_turf';
    case NaturalGrass = 'natural_grass';
    case Indoor = 'indoor';

    public function labelKey(): string
    {
        return "training::messages.surfaces.{$this->value}";
    }
}
