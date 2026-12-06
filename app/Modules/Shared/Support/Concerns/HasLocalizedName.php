<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasLocalizedName
{
    use HasLocalizedAttributes;

    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => $this->localized('name'));
    }
}
