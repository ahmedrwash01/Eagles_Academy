<?php

declare(strict_types=1);

namespace App\Modules\Training\Sections;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\DTOs\ItemSchema;
use App\Modules\Training\Models\Pitch;

final class PitchesSection implements AcademySectionDefinition
{
    public function key(): string
    {
        return 'pitches';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 50;
    }

    public function type(): string
    {
        return 'derived';
    }

    public function icon(): string
    {
        return 'map-pin';
    }

    public function supportsCta(): bool
    {
        return false;
    }

    public function canHide(): bool
    {
        return true;
    }

    public function itemSchema(): ?ItemSchema
    {
        return null;
    }

    public function count(): int
    {
        return Pitch::query()->count();
    }

    public function manageRoute(): string
    {
        return 'schedule.index';
    }
}
