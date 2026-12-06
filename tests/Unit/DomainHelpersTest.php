<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Support\SubscriptionRules;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Shared\Support\Format;
use App\Modules\Training\Enums\SessionTimeStatus;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Queries\TodaySessions;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('subscription rules respect grace days boundary', function (): void {
    $settings = app(SettingsRepository::class);
    $settings->set(SettingKey::GraceDays, 7);

    $rules = new SubscriptionRules($settings);
    $today = CarbonImmutable::parse('2026-11-28');

    $onBoundary = new Subscription([
        'due_on' => '2026-11-21',
        'status' => SubscriptionStatus::Unpaid,
    ]);
    $pastBoundary = new Subscription([
        'due_on' => '2026-11-20',
        'status' => SubscriptionStatus::Unpaid,
    ]);
    $paid = new Subscription([
        'due_on' => '2026-11-10',
        'status' => SubscriptionStatus::Paid,
    ]);

    expect($rules->isLate($onBoundary, $today))->toBeFalse()
        ->and($rules->isLate($pastBoundary, $today))->toBeTrue()
        ->and($rules->isLate($paid, $today))->toBeFalse()
        ->and($rules->daysLate($pastBoundary, $today))->toBe(8);
});

test('percentage change helper handles positive, negative, and zero previous values', function (): void {
    expect(Format::percentageChange(120, 100))->toBe('+20%')
        ->and(Format::percentageChange(80, 100))->toBe('-20%')
        ->and(Format::percentageChange(50, 0))->toBeNull()
        ->and(Format::percentageChange(50, -100))->toBe('+150%');
});

test('compact money helper formats thousands and millions concisely', function (): void {
    expect(Format::compactMoney(850))->toBe('850')
        ->and(Format::compactMoney(89400))->toBe('89k')
        ->and(Format::compactMoney(117600))->toBe('118k')
        ->and(Format::compactMoney(1500000))->toBe('1.5M');
});

test('today sessions status computation marks finished, ongoing, next, and upcoming correctly', function (): void {
    $now = CarbonImmutable::parse('2026-11-28 15:00:00');

    $sessions = collect([
        new TrainingSession(['starts_at' => '2026-11-28 12:00:00', 'ends_at' => '2026-11-28 13:30:00']),
        new TrainingSession(['starts_at' => '2026-11-28 14:30:00', 'ends_at' => '2026-11-28 16:00:00']),
        new TrainingSession(['starts_at' => '2026-11-28 16:30:00', 'ends_at' => '2026-11-28 18:00:00']),
        new TrainingSession(['starts_at' => '2026-11-28 18:30:00', 'ends_at' => '2026-11-28 20:00:00']),
    ]);

    $mapped = TodaySessions::mapWithStatus($sessions, $now);

    expect($mapped->pluck('status')->all())->toBe([
        SessionTimeStatus::Finished,
        SessionTimeStatus::Ongoing,
        SessionTimeStatus::Next,
        SessionTimeStatus::Upcoming,
    ]);
});
