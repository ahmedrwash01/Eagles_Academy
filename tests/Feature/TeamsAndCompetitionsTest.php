<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('team validation rejects invalid age range, future birth year, and other branch coach or pitch', function (): void {
    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);

    $otherCoach = Coach::factory()->create(['branch_id' => $otherBranch->id]);
    $otherPitch = Pitch::factory()->create(['branch_id' => $otherBranch->id]);

    $this->actingAs($owner)->post(route('teams.store'), [
        'age_min' => 2,
        'age_max' => 1,
        'birth_year' => 2099,
        'coach_id' => $otherCoach->id,
        'default_pitch_id' => $otherPitch->id,
    ])->assertSessionHasErrors(['age_min', 'age_max', 'birth_year', 'coach_id', 'default_pitch_id']);

    $this->actingAs($owner)->post(route('teams.store'), [
        'age_min' => 8,
        'age_max' => 10,
    ])->assertSessionHasErrors(['name_ar']);
});

test('inline competition create works and delete team guards against players, future sessions, and fixtures', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);

    $this->actingAs($owner)->postJson(route('competitions.store'), [
        'name_ar' => 'كأس العبور',
        'name_en' => 'Obour Cup',
    ])->assertCreated()->assertJsonFragment(['name_en' => 'Obour Cup']);

    $competition = Competition::query()->where('name_en', 'Obour Cup')->firstOrFail();

    $this->actingAs($owner)->post(route('teams.store'), [
        'coach_id' => $coach->id,
        'default_pitch_id' => $pitch->id,
        'birth_year' => 2015,
        'age_min' => 10,
        'age_max' => 11,
        'competitions' => [$competition->id],
    ])->assertRedirect(route('coaches.index'));

    $team = Team::query()->where('name_en', 'Born 2015')->firstOrFail();
    expect($team->competitions()->pluck('competitions.id')->all())->toBe([$competition->id]);

    $player = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id]);
    $this->actingAs($owner)->delete(route('teams.destroy', $team))->assertSessionHas('toast_error');
    $player->update(['team_id' => null]);

    $session = TrainingSession::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'coach_id' => $coach->id,
        'pitch_id' => $pitch->id,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
    ]);
    $this->actingAs($owner)->delete(route('teams.destroy', $team))->assertSessionHas('toast_error');
    $session->delete();

    $fixture = Fixture::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'pitch_id' => $pitch->id]);
    $this->actingAs($owner)->delete(route('teams.destroy', $team))->assertSessionHas('toast_error');
    $fixture->delete();

    $this->actingAs($owner)->delete(route('teams.destroy', $team))->assertRedirect(route('coaches.index'));
    expect($team->fresh()->trashed())->toBeTrue();
});

test('coaches page enforces page access, branch isolation, and players filter links', function (): void {
    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();

    $restricted = User::factory()->create(['branch_id' => $branch->id]);
    $this->actingAs($restricted)->get(route('coaches.index'))->assertForbidden();

    UserPageAccess::query()->create(['user_id' => $restricted->id, 'page' => PageKey::Coaches]);
    UserPageAccess::query()->create(['user_id' => $restricted->id, 'page' => PageKey::Players]);
    $otherCoach = Coach::factory()->create(['branch_id' => $otherBranch->id]);
    $otherTeam = Team::factory()->create(['branch_id' => $otherBranch->id, 'coach_id' => $otherCoach->id]);

    $this->actingAs($restricted)->get(route('coaches.index'))
        ->assertOk()
        ->assertDontSee($otherCoach->name)
        ->assertDontSee($otherTeam->name);

    $this->actingAs($restricted)->get(route('coaches.edit', $otherCoach))->assertNotFound();
    $this->actingAs($restricted)->get(route('teams.edit', $otherTeam))->assertNotFound();

    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $player = Player::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'status' => PlayerStatus::Active,
    ]);

    $this->actingAs($restricted)->get(route('players.index', ['coach' => $coach->id]))
        ->assertOk()->assertSee($player->name);
    $this->actingAs($restricted)->get(route('players.index', ['team' => $team->id]))
        ->assertOk()->assertSee($player->name);
});

test('fixtures migration backfills competitions from text column', function (): void {
    $migration = require base_path('app/Modules/Training/Database/Migrations/2026_11_30_000004_replace_competition_text_on_fixtures_table.php');
    $migration->down();

    $branch = Branch::factory()->create();
    $team = Team::factory()->create(['branch_id' => $branch->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);

    $fixtureId = DB::table('fixtures')->insertGetId([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'opponent' => 'Al Ahly U14',
        'competition' => 'Migrated Cup',
        'kickoff_at' => now()->addDays(2),
        'pitch_id' => $pitch->id,
        'lineup_status' => 'draft',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration->up();

    expect(Schema::hasColumn('fixtures', 'competition'))->toBeFalse();
    $fixture = Fixture::query()->findOrFail($fixtureId);
    expect($fixture->competition?->name_en)->toBe('Migrated Cup');
});
