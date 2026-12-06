<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Coaches\Queries\CoachActivity;
use App\Modules\Shared\Support\AcademyWeek;
use App\Modules\Training\Enums\PitchFormat;
use App\Modules\Training\Enums\PitchSurface;
use App\Modules\Training\Events\ScheduleEntryCancelled;
use App\Modules\Training\Events\ScheduleEntryRescheduled;
use App\Modules\Training\Events\ScheduleEntryScheduled;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use App\Modules\Training\Queries\ScheduleEntries;
use App\Modules\Training\Queries\TodaySessions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

test('schedule grid shows sessions and fixtures, filters by pitch, and uses constant query count', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $pitchA = Pitch::factory()->create(['branch_id' => $branch->id, 'name_en' => 'Pitch Alpha']);
    $pitchB = Pitch::factory()->create(['branch_id' => $branch->id, 'name_en' => 'Pitch Beta']);

    $week = AcademyWeek::forDate(now());
    $sessionStart = $week->start->addDays(1)->setTime(17, 0);
    TrainingSession::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitchA->id, 'starts_at' => $sessionStart, 'ends_at' => $sessionStart->addMinutes(90)]);
    Fixture::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'opponent' => 'Smouha SC', 'pitch_id' => $pitchB->id, 'kickoff_at' => $week->start->addDays(2)->setTime(18, 0)]);

    $this->actingAs($owner)->get(route('schedule.index', ['week' => $week->start->toDateString()]))->assertOk()->assertSee($team->name)->assertSee('Smouha SC');
    $this->actingAs($owner)->get(route('schedule.index', ['week' => $week->start->toDateString(), 'pitch' => $pitchA->id]))->assertOk()->assertDontSee('Smouha SC');

    DB::flushQueryLog();
    DB::enableQueryLog();
    app(ScheduleEntries::class)->between($week->start, $week->end);
    $baseQueries = count(DB::getQueryLog());

    TrainingSession::factory()->count(5)->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitchA->id, 'starts_at' => $week->start->addDays(3)->setTime(15, 0), 'ends_at' => $week->start->addDays(3)->setTime(16, 0)]);
    DB::flushQueryLog();
    app(ScheduleEntries::class)->between($week->start, $week->end);
    expect(count(DB::getQueryLog()))->toBe($baseQueries);
    DB::disableQueryLog();
});

test('sessions and matches enforce conflicts, reject past dates, and dispatch lifecycle events', function (): void {
    Event::fake([ScheduleEntryScheduled::class, ScheduleEntryRescheduled::class, ScheduleEntryCancelled::class]);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);

    $this->actingAs($owner)->post(route('schedule.sessions.store'), ['type' => 'team', 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'date' => now()->subDay()->toDateString(), 'start_time' => '16:00', 'duration_minutes' => 90])->assertSessionHasErrors('date');

    $date = now()->addDays(3)->toDateString();
    $this->actingAs($owner)->post(route('schedule.sessions.store'), ['type' => 'team', 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'date' => $date, 'start_time' => '16:00', 'duration_minutes' => 90, 'repeat_weeks' => 1])->assertRedirect();
    Event::assertDispatchedTimes(ScheduleEntryScheduled::class, 2);

    $this->actingAs($owner)->post(route('schedule.matches.store'), ['team_id' => $team->id, 'opponent_type' => 'external', 'opponent' => 'Ahly', 'date' => $date, 'start_time' => '16:30', 'duration_minutes' => 90, 'pitch_id' => $pitch->id])->assertSessionHasErrors('conflict');

    $session = TrainingSession::query()->firstOrFail();
    $this->actingAs($owner)->put(route('schedule.sessions.update', $session), ['type' => 'team', 'team_id' => $team->id, 'coach_id' => $coach->id, 'pitch_id' => $pitch->id, 'date' => $date, 'start_time' => '18:00', 'duration_minutes' => 90])->assertRedirect();
    Event::assertDispatched(ScheduleEntryRescheduled::class);

    $this->actingAs($owner)->post(route('schedule.sessions.cancel', $session))->assertRedirect();
    expect($session->fresh()->cancelled_at)->not->toBeNull();
    Event::assertDispatched(ScheduleEntryCancelled::class);
});

test('pitch crud, delete guard, dashboard today sessions, schedule vs lineup access, and branch isolation', function (): void {
    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);

    $this->actingAs($owner)->post(route('pitches.store'), ['name_ar' => 'ملعب 1', 'name_en' => 'Field 1', 'surface' => PitchSurface::ArtificialTurf->value, 'size' => PitchFormat::SevenBySeven->value, 'is_owned' => '0', 'hourly_rent' => '450', 'has_lighting' => '1'])->assertRedirect(route('schedule.index'));

    $pitch = Pitch::query()->where('name_en', 'Field 1')->firstOrFail();
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $fixture = Fixture::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'pitch_id' => $pitch->id, 'kickoff_at' => now()->addMinutes(30)]);

    expect(app(TodaySessions::class)->forToday())->toHaveCount(1);
    expect(app(CoachActivity::class)->statusesFor(collect([$coach]), now()->addMinutes(40)))->not->toBeEmpty();

    $this->actingAs($owner)->delete(route('pitches.destroy', $pitch))->assertSessionHas('toast_error');
    $fixture->update(['cancelled_at' => now()]);
    $this->actingAs($owner)->delete(route('pitches.destroy', $pitch))->assertRedirect(route('schedule.index'));
    expect($pitch->fresh()->trashed())->toBeTrue();

    $scheduleOnly = User::factory()->create(['branch_id' => $branch->id]);
    UserPageAccess::query()->create(['user_id' => $scheduleOnly->id, 'page' => PageKey::Schedule]);
    $this->actingAs($scheduleOnly)->get(route('schedule.index'))->assertOk();
    $this->actingAs($scheduleOnly)->get(route('lineup.index'))->assertForbidden();

    $otherPitch = Pitch::factory()->create(['branch_id' => $otherBranch->id]);
    $this->actingAs($owner)->get(route('pitches.edit', $otherPitch))->assertNotFound();
});
