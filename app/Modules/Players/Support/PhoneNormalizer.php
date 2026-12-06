<?php

declare(strict_types=1);

namespace App\Modules\Players\Support;

final class PhoneNormalizer
{
    private const ARABIC_DIGITS = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    private const WESTERN_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    public static function normalize(string $phone): string
    {
        $western = str_replace(self::ARABIC_DIGITS, self::WESTERN_DIGITS, trim($phone));
        $digits = preg_replace('/[^0-9]/', '', $western) ?? '';

        if (str_starts_with($digits, '0020')) {
            return '0'.substr($digits, 4);
        }

        if (str_starts_with($digits, '20') && strlen($digits) === 12) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }

    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
