<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Support\AgeRangeLabel;
use App\Modules\Academy\Support\TeamNameGenerator;
use App\Modules\Coaches\Enums\CoachStatus;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Coaches\Queries\CoachActivity;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Shared\Support\AcademyWeek;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('academy week uses Saturday start by default and adapts to week_starts_on setting', function (): void {
    $wednesday = CarbonImmutable::parse('2026-12-02 14:30:00');
    $week = AcademyWeek::forDate($wednesday);

    expect($week->weekStartsOn)->toBe(CarbonInterface::SATURDAY);
    expect($week->start->toDateTimeString())->toBe('2026-11-28 00:00:00');
    expect($week->end->toDateTimeString())->toBe('2026-12-04 23:59:59');
    expect($week->contains(CarbonImmutable::parse('2026-11-28 00:00:00')))->toBeTrue();
    expect($week->contains(CarbonImmutable::parse('2026-12-05 00:00:00')))->toBeFalse();

    app(SettingsRepository::class)->set(SettingKey::WeekStartsOn, (string) CarbonInterface::MONDAY);
    $mondayWeek = AcademyWeek::forDate($wednesday);

    expect($mondayWeek->start->toDateTimeString())->toBe('2026-11-30 00:00:00');
    expect($mondayWeek->end->toDateTimeString())->toBe('2026-12-06 23:59:59');
});

test('coach status resolves on_leave over running session, on_pitch during session, and off_duty otherwise', function (): void {
    $branch = Branch::factory()->create();
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);

    $onLeave = Coach::factory()->create(['branch_id' => $branch->id, 'is_on_leave' => true]);
    $onPitch = Coach::factory()->create(['branch_id' => $branch->id, 'is_on_leave' => false]);
    $offDuty = Coach::factory()->create(['branch_id' => $branch->id, 'is_on_leave' => false]);

    $now = CarbonImmutable::parse('2026-12-01 16:00:00');

    TrainingSession::factory()->create([
        'branch_id' => $branch->id,
        'coach_id' => $onLeave->id,
        'pitch_id' => $pitch->id,
        'starts_at' => $now->subMinutes(15),
        'ends_at' => $now->addMinutes(45),
    ]);

    TrainingSession::factory()->create([
        'branch_id' => $branch->id,
        'coach_id' => $onPitch->id,
        'pitch_id' => $pitch->id,
        'starts_at' => $now->subMinutes(15),
        'ends_at' => $now->addMinutes(45),
    ]);

    TrainingSession::factory()->create([
        'branch_id' => $branch->id,
        'coach_id' => $offDuty->id,
        'pitch_id' => $pitch->id,
        'starts_at' => $now->addHours(2),
        'ends_at' => $now->addHours(3),
    ]);

    $statuses = app(CoachActivity::class)->statusesFor(collect([$onLeave, $onPitch, $offDuty]), $now);

    expect($statuses[$onLeave->id])->toBe(CoachStatus::OnLeave);
    expect($statuses[$onPitch->id])->toBe(CoachStatus::OnPitch);
    expect($statuses[$offDuty->id])->toBe(CoachStatus::OffDuty);
});

test('team name generator builds bilingual birth year names when both names are empty', function (): void {
    $names = TeamNameGenerator::resolve('', null, 2015);
    expect($names)->toBe(['name_ar' => 'مواليد 2015', 'name_en' => 'Born 2015']);

    $custom = TeamNameGenerator::resolve('حراس المرمى', 'Goalkeepers', null);
    expect($custom)->toBe(['name_ar' => 'حراس المرمى', 'name_en' => 'Goalkeepers']);
});

test('age range label formats single age and range with arabic pluralisation', function (): void {
    app()->setLocale('ar');
    expect(AgeRangeLabel::format(9, 9))->toBe('9 سنوات');
    expect(AgeRangeLabel::format(4, 7))->toBe('4–7 سنوات');
    expect(AgeRangeLabel::format(9, 17))->toBe('9–17 سنة');

    app()->setLocale('en');
    expect(AgeRangeLabel::format(9, 9))->toBe('9 years');
    expect(AgeRangeLabel::format(4, 7))->toBe('4–7 years');
});
