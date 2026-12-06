<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Attendance\Events\AttendanceRecordingOverdue;
use App\Modules\Attendance\Events\PlayerMarkedAbsent;
use App\Modules\Attendance\Exports\AttendanceRatingsExport;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Attendance\Providers\AttendanceBadgeProvider;
use App\Modules\Attendance\Queries\UnrecordedEntries;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Facades\Event;
use Maatwebsite\Excel\Facades\Excel;

test('unrecorded entries exclude cancelled and future entries and match sidebar badge', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);

    TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->subHours(4), 'ends_at' => now()->subHours(2)]);
    TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->subHours(5), 'ends_at' => now()->subHours(3), 'cancelled_at' => now()]);
    TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->addHours(2), 'ends_at' => now()->addHours(4)]);

    $this->actingAs($owner);
    expect(app(UnrecordedEntries::class)->count())->toBe(1);
    expect(app(AttendanceBadgeProvider::class)->counts($owner)['attendance'])->toBe(1);
});

test('save attendance validates roster, version lock, future/cancelled guard, and fires absence events only on change', function (): void {
    Event::fake([PlayerMarkedAbsent::class]);

    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    $p1 = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);
    $p2 = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);
    $foreign = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);

    $session = TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->subHours(2), 'ends_at' => now()->subHour()]);
    $future = TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->addHours(2), 'ends_at' => now()->addHours(3)]);

    $this->actingAs($owner)->post(route('attendance.store'), ['entry' => "session-{$future->id}", 'statuses' => [$p1->id => 'present', $p2->id => 'present']])->assertSessionHas('toast_error');
    $this->actingAs($owner)->post(route('attendance.store'), ['entry' => "session-{$session->id}", 'statuses' => [$p1->id => 'present']])->assertSessionHas('toast_error');
    $this->actingAs($owner)->post(route('attendance.store'), ['entry' => "session-{$session->id}", 'statuses' => [$p1->id => 'present', $foreign->id => 'present']])->assertSessionHas('toast_error');

    $this->actingAs($owner)->post(route('attendance.store'), [
        'entry' => "session-{$session->id}",
        'statuses' => [$p1->id => 'present', $p2->id => 'absent'],
    ])->assertRedirect();

    Event::assertDispatchedTimes(PlayerMarkedAbsent::class, 1);
    $sheet = AttendanceSheet::query()->firstOrFail();
    expect($sheet->version)->toBe(1);

    $this->actingAs($owner)->post(route('attendance.store'), [
        'entry' => "session-{$session->id}",
        'version' => 1,
        'statuses' => [$p1->id => 'excused', $p2->id => 'absent'],
    ])->assertRedirect();

    Event::assertDispatchedTimes(PlayerMarkedAbsent::class, 2);
    expect($sheet->fresh()->version)->toBe(2)->and($sheet->fresh()->edited_by)->toBe($owner->id);

    $this->actingAs($owner)->post(route('attendance.store'), [
        'entry' => "session-{$session->id}",
        'version' => 1,
        'statuses' => [$p1->id => 'present', $p2->id => 'absent'],
    ])->assertSessionHas('toast_error');
});

test('attendance reminders command dispatches once per overdue entry and export downloads workbook', function (): void {
    Event::fake([AttendanceRecordingOverdue::class]);
    Excel::fake();

    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);

    TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->subHours(4), 'ends_at' => now()->subMinutes(90)]);
    TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'starts_at' => now()->subHours(2), 'ends_at' => now()->subMinutes(15)]);

    $this->artisan('attendance:send-reminders')->assertSuccessful();
    $this->artisan('attendance:send-reminders')->assertSuccessful();
    Event::assertDispatchedTimes(AttendanceRecordingOverdue::class, 1);

    $this->actingAs($owner)->get(route('attendance.export', ['month' => now()->format('Y-m')]))->assertOk();
    Excel::assertDownloaded('attendance-ratings-'.now()->format('Y-m').'.xlsx', static fn (AttendanceRatingsExport $export): bool => count($export->sheets()) === 2);
});
