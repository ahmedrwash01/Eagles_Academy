<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Exceptions;

use DomainException;

final class InsufficientStock extends DomainException
{
    public static function forProduct(string $name, ?int $size = null): self
    {
        if ($size !== null) {
            return new self(__('inventory::messages.errors.insufficient_sized', ['name' => $name, 'size' => $size]));
        }

        return new self(__('inventory::messages.errors.insufficient', ['name' => $name]));
    }

    public static function sizeRequired(string $name): self
    {
        return new self(__('inventory::messages.errors.size_required', ['name' => $name]));
    }
}
