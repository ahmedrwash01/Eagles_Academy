<?php

declare(strict_types=1);

namespace App\Modules\Access\Enums;

enum MenuGroup: string
{
    case Management = 'management';
    case Training = 'training';
    case Finance = 'finance';
    case App = 'app';
    case System = 'system';

    public function labelKey(): string
    {
        return "shared::navigation.groups.{$this->value}";
    }
}
