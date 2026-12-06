<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Coaches\Contracts\CoachCardMetric;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Coaches\Queries\CoachCards;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

test('coaches page renders cards, teams table, and subtitle counts in constant query count', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);

    $c1 = Coach::factory()->technicalDirector()->create(['branch_id' => $branch->id]);
    $c2 = Coach::factory()->goalkeeperCoach()->create(['branch_id' => $branch->id]);
    Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $c1->id, 'default_pitch_id' => $pitch->id]);

    $this->actingAs($owner)->get(route('coaches.index'))
        ->assertOk()
        ->assertSee($c1->name)
        ->assertSee($c2->name);

    DB::flushQueryLog();
    DB::enableQueryLog();
    app(CoachCards::class)->fetch();
    $twoCoachQueries = count(DB::getQueryLog());

    Coach::factory()->count(4)->create(['branch_id' => $branch->id]);
    DB::flushQueryLog();
    app(CoachCards::class)->fetch();
    $sixCoachQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($sixCoachQueries)->toBe($twoCoachQueries);
});

test('coach metric registry orders by order and renders extra tagged metrics on the card', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    Coach::factory()->create(['branch_id' => $branch->id]);

    $extra = new class implements CoachCardMetric
    {
        public function key(): string
        {
            return 'pending_ratings';
        }

        public function labelKey(): string
        {
            return 'Pending ratings test';
        }

        public function order(): int
        {
            return 5;
        }

        public function resolve(Collection $coaches): array
        {
            return $coaches->mapWithKeys(fn (Coach $c): array => [$c->id => 77])->all();
        }
    };

    $this->app->instance('test.extra_metric', $extra);
    $this->app->tag(['test.extra_metric'], CoachCardMetric::class);

    $this->actingAs($owner)->get(route('coaches.index'))
        ->assertOk()
        ->assertSeeInOrder(['Pending ratings test', __('coaches::messages.metrics.players')])
        ->assertSee('77');
});

test('creating and updating coach validates rules and creates hashed account with one-time password', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);

    $this->actingAs($owner)->post(route('coaches.store'), [
        'name' => '',
        'phone' => '12345',
        'title_ar' => '',
        'title_en' => '',
        'create_account' => '1',
        'username' => 'BAD USER',
    ])->assertSessionHasErrors(['name', 'phone', 'title_ar', 'title_en', 'username']);

    $response = $this->actingAs($owner)->post(route('coaches.store'), [
        'name' => 'كابتن كريم',
        'phone' => '01012345678',
        'title_ar' => 'مدرب فئات سنية',
        'title_en' => 'Age-group coach',
        'create_account' => '1',
        'username' => 'karim.coach',
    ]);

    $response->assertRedirect(route('coaches.index'));
    $plain = session('generated_password');
    expect($plain)->toBeString()->toHaveLength(10);

    $coach = Coach::query()->where('phone', '01012345678')->firstOrFail();
    $user = $coach->user()->firstOrFail();
    expect($user->branch_id)->toBe($branch->id);
    expect(UserPageAccess::query()->where('user_id', $user->id)->count())->toBe(0);
    expect(Hash::check($plain, $user->password))->toBeTrue();

    $this->actingAs($owner)->post(route('coaches.account.password', $coach))
        ->assertSessionHas('generated_password');
    expect(session('generated_password'))->not->toBe($plain);
});

test('remove coach guards against active teams and future sessions, and deactivates user on soft delete', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $user = User::factory()->create(['branch_id' => $branch->id, 'is_active' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id, 'user_id' => $user->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);

    $this->actingAs($owner)->delete(route('coaches.destroy', $coach))
        ->assertSessionHas('toast_error');
    expect($coach->fresh()->trashed())->toBeFalse();

    $team->update(['coach_id' => null]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    $session = TrainingSession::factory()->create([
        'branch_id' => $branch->id,
        'coach_id' => $coach->id,
        'pitch_id' => $pitch->id,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
    ]);

    $this->actingAs($owner)->delete(route('coaches.destroy', $coach))
        ->assertSessionHas('toast_error');

    $session->update(['starts_at' => now()->subDays(2), 'ends_at' => now()->subDays(2)->addHour()]);
    $this->actingAs($owner)->delete(route('coaches.destroy', $coach))
        ->assertRedirect(route('coaches.index'));

    expect($coach->fresh()->trashed())->toBeTrue();
    expect($user->fresh()->is_active)->toBeFalse();
});
