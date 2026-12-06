<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

final class Locale
{
    public static function current(): string
    {
        return app()->getLocale();
    }

    public static function direction(): string
    {
        return self::isRtl() ? 'rtl' : 'ltr';
    }

    public static function isRtl(): bool
    {
        return self::current() === 'ar';
    }

    /**
     * @return list<string>
     */
    public static function supported(): array
    {
        /** @var list<string> $locales */
        $locales = config('academy.supported_locales', ['ar', 'en']);

        return $locales;
    }

    public static function other(): string
    {
        return self::current() === 'ar' ? 'en' : 'ar';
    }
}
