<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Events\AttendanceRecordingOverdue;
use App\Modules\Attendance\Events\PlayerMarkedAbsent;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Attendance\Providers\AttendanceBadgeProvider;
use App\Modules\Attendance\Queries\AttendanceSummary;
use App\Modules\Attendance\Queries\WeekAttendance;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

test('unrecorded entries badge matches summary tile and reminder command fires once after threshold', function (): void {
    Event::fake([AttendanceRecordingOverdue::class]);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);

    $overdue = TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->subHours(4), 'ends_at' => now()->subHours(2)]);
    TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->addHours(2), 'ends_at' => now()->addHours(4)]);
    TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->subHours(3), 'ends_at' => now()->subHour(), 'cancelled_at' => now()]);

    $badge = app(AttendanceBadgeProvider::class)->counts($owner)[PageKey::Attendance->value];
    expect($badge)->toBe(1)->and(app(AttendanceSummary::class)->forMonth()['unrecordedCount'])->toBe(1);

    $this->artisan('attendance:send-reminders')->assertSuccessful();
    $this->artisan('attendance:send-reminders')->assertSuccessful();
    Event::assertDispatchedTimes(AttendanceRecordingOverdue::class, 1);
    expect($overdue->id)->toBeInt();
});

test('save attendance validates recordability, payload, version lock, and fires absent events only on changes', function (): void {
    Event::fake([PlayerMarkedAbsent::class]);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    $p1 = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);
    $p2 = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);

    $session = TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->subHours(2), 'ends_at' => now()->subMinutes(30)]);
    $future = TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->addHours(2), 'ends_at' => now()->addHours(3)]);

    $this->actingAs($owner)->post(route('attendance.store'), ['entry' => "session-{$future->id}", 'statuses' => [$p1->id => AttendanceStatus::Present->value, $p2->id => AttendanceStatus::Present->value]])->assertSessionHas('toast_error');
    $this->actingAs($owner)->post(route('attendance.store'), ['entry' => "session-{$session->id}", 'statuses' => [$p1->id => AttendanceStatus::Present->value]])->assertSessionHas('toast_error');

    $this->actingAs($owner)->post(route('attendance.store'), ['entry' => "session-{$session->id}", 'statuses' => [$p1->id => AttendanceStatus::Present->value, $p2->id => AttendanceStatus::Absent->value]])->assertSessionHas('toast_success');
    Event::assertDispatchedTimes(PlayerMarkedAbsent::class, 1);

    $sheet = AttendanceSheet::query()->firstOrFail();
    expect($sheet->version)->toBe(1);

    $this->actingAs($owner)->post(route('attendance.store'), ['entry' => "session-{$session->id}", 'version' => 1, 'statuses' => [$p1->id => AttendanceStatus::Excused->value, $p2->id => AttendanceStatus::Absent->value]])->assertSessionHas('toast_success');
    expect($sheet->fresh()->version)->toBe(2)->and($sheet->fresh()->edited_by)->toBe($owner->id);
    Event::assertDispatchedTimes(PlayerMarkedAbsent::class, 2);

    $this->actingAs($owner)->post(route('attendance.store'), ['entry' => "session-{$session->id}", 'version' => 1, 'statuses' => [$p1->id => AttendanceStatus::Present->value, $p2->id => AttendanceStatus::Absent->value]])->assertSessionHas('toast_error');
});

test('week attendance uses constant queries and attendance export downloads xlsx workbook', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->subHour(), 'ends_at' => now()]);

    DB::flushQueryLog();
    DB::enableQueryLog();
    app(WeekAttendance::class)->forWeek(null);
    $base = count(DB::getQueryLog());
    TrainingSession::factory()->count(4)->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2)]);
    DB::flushQueryLog();
    app(WeekAttendance::class)->forWeek(null);
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual($base);
    DB::disableQueryLog();

    $this->actingAs($owner)->get(route('attendance.index'))->assertOk();
    $this->actingAs($owner)->get(route('attendance.export', ['month' => now()->format('Y-m')]))->assertOk()->assertHeader('content-disposition');
});
