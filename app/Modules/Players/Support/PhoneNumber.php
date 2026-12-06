<?php

declare(strict_types=1);

namespace App\Modules\Players\Support;

final class PhoneNumber
{
    private const ARABIC_DIGITS = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    private const WESTERN_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    public static function normalise(string $phone): string
    {
        $western = str_replace(self::ARABIC_DIGITS, self::WESTERN_DIGITS, trim($phone));
        $digits = preg_replace('/\D+/', '', $western) ?? '';

        if (str_starts_with($digits, '0020') && strlen($digits) === 14) {
            return '0'.substr($digits, 4);
        }

        if (str_starts_with($digits, '20') && strlen($digits) === 12) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }

    public static function isEgyptianMobile(string $phone): bool
    {
        return preg_match('/^01[0125]\d{8}$/', self::normalise($phone)) === 1;
    }

    public static function format(string $phone): string
    {
        $digits = self::normalise($phone);

        if (strlen($digits) === 11) {
            return substr($digits, 0, 3).' '.substr($digits, 3, 4).' '.substr($digits, 7, 4);
        }

        return $digits !== '' ? $digits : $phone;
    }
}
