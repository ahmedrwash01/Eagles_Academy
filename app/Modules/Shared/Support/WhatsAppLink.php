<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

use App\Modules\Players\Support\PhoneNumber;

final class WhatsAppLink
{
    public static function url(string $phone, ?string $text = null): string
    {
        $normalized = PhoneNumber::normalise($phone);

        if (str_starts_with($normalized, '0') && strlen($normalized) === 11) {
            $international = '20'.substr($normalized, 1);
        } elseif (str_starts_with($normalized, '1') && strlen($normalized) === 10) {
            $international = '20'.$normalized;
        } elseif (str_starts_with($normalized, '20')) {
            $international = $normalized;
        } else {
            $international = $normalized;
        }

        $base = "https://wa.me/{$international}";

        if ($text !== null && trim($text) !== '') {
            return $base.'?text='.rawurlencode(trim($text));
        }

        return $base;
    }
}
