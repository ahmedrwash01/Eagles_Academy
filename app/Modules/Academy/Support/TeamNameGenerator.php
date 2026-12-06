<?php

declare(strict_types=1);

namespace App\Modules\Academy\Support;

final class TeamNameGenerator
{
    /**
     * @return array{name_ar: string, name_en: string}
     */
    public static function resolve(?string $nameAr, ?string $nameEn, ?int $birthYear): array
    {
        $ar = trim((string) $nameAr);
        $en = trim((string) $nameEn);

        if ($ar === '' && $en === '' && $birthYear !== null) {
            return [
                'name_ar' => "مواليد {$birthYear}",
                'name_en' => "Born {$birthYear}",
            ];
        }

        return [
            'name_ar' => $ar !== '' ? $ar : $en,
            'name_en' => $en !== '' ? $en : $ar,
        ];
    }
}
