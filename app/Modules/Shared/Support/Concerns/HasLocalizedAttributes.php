<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support\Concerns;

use App\Modules\Shared\Support\Locale;

trait HasLocalizedAttributes
{
    protected function localized(string $base): string
    {
        $primaryAttr = Locale::isRtl() ? "{$base}_ar" : "{$base}_en";
        $fallbackAttr = Locale::isRtl() ? "{$base}_en" : "{$base}_ar";

        $primary = $this->{$primaryAttr} ?? null;
        $fallback = $this->{$fallbackAttr} ?? null;

        return (string) ($primary ?: $fallback ?: '');
    }
}
