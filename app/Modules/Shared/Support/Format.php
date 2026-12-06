<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final class Format
{
    public static function number(int|float|string $value, int $decimals = 0): string
    {
        return number_format((float) $value, $decimals, '.', ',');
    }

    public static function money(int|float|string $amount, bool $withDecimals = false): string
    {
        $numeric = (float) $amount;
        $decimals = $withDecimals || fmod(abs($numeric), 1.0) > 0.001 ? 2 : 0;

        return number_format($numeric, $decimals, '.', ',').' '.__('shared::ui.currency');
    }

    public static function compactMoney(int|float|string $amount): string
    {
        $numeric = (float) $amount;
        $sign = $numeric < 0 ? '-' : '';
        $abs = abs($numeric);

        if ($abs >= 1_000_000) {
            $formatted = rtrim(rtrim(number_format($abs / 1_000_000, 1, '.', ''), '0'), '.');

            return $sign.$formatted.'M';
        }

        if ($abs >= 1_000) {
            return $sign.((int) round($abs / 1_000)).'k';
        }

        return $sign.((int) round($abs));
    }

    public static function percentageChange(int|float|string $current, int|float|string $previous): ?string
    {
        $prev = (float) $previous;
        if (abs($prev) < 0.00001) {
            return null;
        }

        $curr = (float) $current;
        $percent = (int) round((($curr - $prev) / abs($prev)) * 100);

        return ($percent > 0 ? '+' : '').$percent.'%';
    }

    public static function date(DateTimeInterface|string|null $date, string $format = 'Y-m-d'): string
    {
        if ($date === null) {
            return '—';
        }

        $carbon = $date instanceof DateTimeInterface
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::parse($date);

        return $carbon->locale(Locale::current())->translatedFormat($format);
    }

    public static function datetime(DateTimeInterface|string|null $date, string $format = 'Y-m-d H:i'): string
    {
        return self::date($date, $format);
    }

    public static function nl2br(?string $text): string
    {
        return nl2br(e((string) $text));
    }

    public static function like(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($term)).'%';
    }
}
