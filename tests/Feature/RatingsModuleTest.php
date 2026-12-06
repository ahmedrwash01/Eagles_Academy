<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Database\Seeders\RatingCriteriaSeeder;
use App\Modules\Ratings\Events\RatingReminderRequested;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Ratings\Models\RatingCriterion;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Support\Facades\Event;

test('criteria crud archives scored criteria and rating save/publish respects settings', function (): void {
    $this->seed(RatingCriteriaSeeder::class);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);

    app(SettingsRepository::class)->set(SettingKey::RatingsPublishImmediately, '0');

    $criteria = RatingCriterion::query()->active()->get();
    $scores = $criteria->mapWithKeys(static fn (RatingCriterion $c): array => [$c->id => 8])->all();

    $this->actingAs($owner)->put(route('ratings.update', $player), [
        'period' => now()->format('Y-m-01'),
        'scores' => $scores,
        'note' => 'عمل رائع',
    ])->assertRedirect();

    $rating = Rating::query()->where('player_id', $player->id)->firstOrFail();
    expect($rating->average)->toBe('8.0')->and($rating->published_at)->toBeNull();

    $this->actingAs($owner)->post(route('criteria.archive', $criteria->first()))->assertRedirect();
    expect($criteria->first()->fresh()->archived_at)->not->toBeNull();
    expect($rating->scores()->count())->toBe(4);

    $this->actingAs($owner)->post(route('ratings.publish-all'), ['period' => now()->format('Y-m')])->assertRedirect();
    expect($rating->fresh()->published_at)->not->toBeNull();
});

test('rating reminder enforces 24h cooldown and page enforces access control and branch isolation', function (): void {
    Event::fake([RatingReminderRequested::class]);

    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);

    $this->actingAs($owner)->post(route('ratings.remind', $coach), ['period' => now()->format('Y-m')])->assertRedirect();
    Event::assertDispatchedTimes(RatingReminderRequested::class, 1);

    $this->actingAs($owner)->post(route('ratings.remind', $coach), ['period' => now()->format('Y-m')])->assertSessionHas('toast_error');
    Event::assertDispatchedTimes(RatingReminderRequested::class, 1);

    $noAccess = User::factory()->create(['branch_id' => $branch->id]);
    $this->actingAs($noAccess)->get(route('attendance.index'))->assertForbidden();

    UserPageAccess::query()->create(['user_id' => $noAccess->id, 'page' => PageKey::Attendance]);
    $this->actingAs($noAccess)->get(route('attendance.index'))->assertOk();

    $otherPlayer = Player::factory()->create(['branch_id' => $otherBranch->id, 'status' => PlayerStatus::Active]);
    $this->actingAs($owner)->get(route('ratings.edit', $otherPlayer))->assertNotFound();
});

test('players profile section and coaches pending ratings metric integrate cleanly', function (): void {
    $this->seed(RatingCriteriaSeeder::class);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);

    $this->actingAs($owner)->get(route('coaches.index'))
        ->assertOk()
        ->assertSee(__('ratings::messages.metrics.pending_ratings'));

    $this->actingAs($owner)->get(route('players.show', $player))
        ->assertOk()
        ->assertSee(__('attendance::messages.profile.title'));
});
