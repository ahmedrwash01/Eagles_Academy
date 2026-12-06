<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Enums;

enum ProductCategory: string
{
    case Clothing = 'clothing';
    case Equipment = 'equipment';

    public function labelKey(): string
    {
        return "inventory::messages.categories.{$this->value}";
    }
}
