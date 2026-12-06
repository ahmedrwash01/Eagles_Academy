<?php

declare(strict_types=1);

use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Finance\DTOs\FinanceRange;
use App\Modules\Finance\Enums\RevenueSource;
use App\Modules\Shared\Support\Format;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(TestCase::class);

test('FinanceRange computes month, year, leap day, short month, completed period, and invalid fallback', function (): void {
    $leap = CarbonImmutable::parse('2024-02-29 12:00:00');
    $rLeap = FinanceRange::fromInput('month', '2024-02', null, $leap);
    expect($rLeap->start->toDateString())->toBe('2024-02-01')
        ->and($rLeap->end->toDateString())->toBe('2024-02-29')
        ->and($rLeap->prevStart->toDateString())->toBe('2024-01-01')
        ->and($rLeap->prevEnd->toDateString())->toBe('2024-01-29')
        ->and($rLeap->canGoNext)->toBeFalse();

    $short = CarbonImmutable::parse('2026-03-31 12:00:00');
    $rShort = FinanceRange::fromInput('month', '2026-03', null, $short);
    expect($rShort->prevStart->toDateString())->toBe('2026-02-01')
        ->and($rShort->prevEnd->toDateString())->toBe('2026-02-28');

    $completed = FinanceRange::fromInput('month', '2026-01', null, $short);
    expect($completed->end->toDateString())->toBe('2026-01-31')
        ->and($completed->prevEnd->toDateString())->toBe('2025-12-31')
        ->and($completed->canGoNext)->toBeTrue();

    $rYearLeap = FinanceRange::fromInput('year', null, '2024', $leap);
    expect($rYearLeap->prevEnd->toDateString())->toBe('2023-02-28');

    $invalid = FinanceRange::fromInput('month', '2099-12', null, $short);
    expect($invalid->start->format('Y-m'))->toBe('2026-03');
});

test('percentageChange returns null on zero previous and RevenueSource maps purposes', function (): void {
    expect(Format::percentageChange(500, 0))->toBeNull()
        ->and(Format::percentageChange(120, 100))->toBe('+20%');

    expect(RevenueSource::Subscriptions->purposes())->toBe([PaymentPurpose::Registration, PaymentPurpose::Subscription])
        ->and(RevenueSource::Private->purposes())->toBe([PaymentPurpose::PrivatePackage])
        ->and(RevenueSource::Trips->purposes())->toBe([PaymentPurpose::Trip])
        ->and(RevenueSource::Merchandise->purposes())->toBe([PaymentPurpose::Merchandise])
        ->and(RevenueSource::Banners->purposes())->toBe([PaymentPurpose::Banner]);
});
