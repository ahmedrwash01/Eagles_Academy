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
use App\Modules\Ratings\Metrics\PendingRatingsMetric;
use App\Modules\Ratings\Models\Rating;
use App\Modules\Ratings\Models\RatingCriterion;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Support\Facades\Event;

test('criteria crud archives used criteria without losing old rating scores', function (): void {
    $this->seed(RatingCriteriaSeeder::class);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);

    $this->actingAs($owner)->post(route('criteria.store'), ['name_ar' => 'السرعة', 'name_en' => 'Speed', 'min_score' => 1, 'max_score' => 10])->assertRedirect();
    $criterion = RatingCriterion::query()->where('name_en', 'Speed')->firstOrFail();

    $scores = RatingCriterion::query()->active()->pluck('id')->mapWithKeys(fn (int $id): array => [$id => 8])->all();
    $this->actingAs($owner)->put(route('ratings.update', $player), ['period' => now()->format('Y-m'), 'scores' => $scores, 'note' => 'Good'])->assertRedirect();

    $this->actingAs($owner)->post(route('criteria.archive', $criterion))->assertRedirect();
    expect($criterion->fresh()->archived_at)->not->toBeNull();
    expect(Rating::query()->firstOrFail()->scores()->where('criterion_id', $criterion->id)->exists())->toBeTrue();
});

test('ratings save, manual publish, publish-all, reminder cooldown, and coach metric work end to end', function (): void {
    Event::fake([RatingReminderRequested::class]);
    $this->seed(RatingCriteriaSeeder::class);
    app(SettingsRepository::class)->set(SettingKey::RatingsPublishImmediately, '0');

    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $coach = Coach::factory()->create(['branch_id' => $branch->id]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'coach_id' => $coach->id]);
    $p1 = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);
    $p2 = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);

    $criteria = RatingCriterion::query()->active()->get();
    $this->actingAs($owner)->put(route('ratings.update', $p1), ['period' => now()->format('Y-m'), 'scores' => [$criteria[0]->id => 15]])->assertSessionHasErrors("scores.{$criteria[0]->id}");

    $validScores = $criteria->pluck('id')->mapWithKeys(fn (int $id): array => [$id => 9])->all();
    $this->actingAs($owner)->put(route('ratings.update', $p1), ['period' => now()->format('Y-m'), 'scores' => $validScores, 'note' => 'Great'])->assertRedirect();

    $rating = Rating::query()->where('player_id', $p1->id)->firstOrFail();
    expect((float) $rating->average)->toBe(9.0)->and($rating->published_at)->toBeNull();

    expect(app(PendingRatingsMetric::class)->resolve(collect([$coach]))[$coach->id])->toBe(1);

    $this->actingAs($owner)->post(route('ratings.publish', $rating))->assertRedirect();
    expect($rating->fresh()->published_at)->not->toBeNull();

    $this->actingAs($owner)->put(route('ratings.update', $p2), ['period' => now()->format('Y-m'), 'scores' => $validScores])->assertRedirect();
    $this->actingAs($owner)->post(route('ratings.publish-all'), ['period' => now()->format('Y-m')])->assertRedirect();
    expect(Rating::query()->whereNull('published_at')->count())->toBe(0);

    $this->actingAs($owner)->post(route('ratings.remind', $coach), ['period' => now()->format('Y-m')])->assertSessionHas('toast_success');
    $this->actingAs($owner)->post(route('ratings.remind', $coach), ['period' => now()->format('Y-m')])->assertSessionHas('toast_error');
    Event::assertDispatchedTimes(RatingReminderRequested::class, 1);
});

test('attendance page enforces access control and player profile section requires attendance page permission', function (): void {
    $this->seed(RatingCriteriaSeeder::class);
    $branch = Branch::factory()->create();
    $user = User::factory()->create(['branch_id' => $branch->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);

    $this->actingAs($user)->get(route('attendance.index'))->assertForbidden();

    UserPageAccess::query()->create(['user_id' => $user->id, 'page' => PageKey::Players]);
    $this->actingAs($user)->get(route('players.show', $player))->assertOk()->assertDontSee(__('attendance::messages.profile.title'));

    UserPageAccess::query()->create(['user_id' => $user->id, 'page' => PageKey::Attendance]);
    $this->actingAs($user)->get(route('attendance.index'))->assertOk();
    $this->actingAs($user)->get(route('players.show', $player))->assertOk()->assertSee(__('attendance::messages.profile.title'));
});
