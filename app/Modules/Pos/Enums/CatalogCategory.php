<?php

declare(strict_types=1);

namespace App\Modules\Pos\Enums;

enum CatalogCategory: string
{
    case Subscriptions = 'subscriptions';
    case Private = 'private';
    case Clothing = 'clothing';
    case Equipment = 'equipment';
    case Trips = 'trips';

    public function labelKey(): string
    {
        return "pos::messages.categories.{$this->value}";
    }
}
