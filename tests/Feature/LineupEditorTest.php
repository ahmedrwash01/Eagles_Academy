<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Lineup\Events\LineupPublished;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Enums\LineupStatus;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use Illuminate\Support\Facades\Event;

test('lineup index redirects to next fixture or renders empty state', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);

    $this->actingAs($owner)->get(route('lineup.index'))->assertOk()->assertSee(__('lineup::messages.empty_title'));

    $team = Team::factory()->create(['branch_id' => $branch->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);
    $fixture = Fixture::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'pitch_id' => $pitch->id, 'kickoff_at' => now()->addDays(2)]);

    $this->actingAs($owner)->get(route('lineup.index'))->assertRedirect(route('lineup.show', $fixture));
});

test('lineup save validates eligibility, 11 starters on publish, version lock, kickoff lock, and dispatches event', function (): void {
    Event::fake([LineupPublished::class]);

    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $team = Team::factory()->create(['branch_id' => $branch->id]);
    $otherTeam = Team::factory()->create(['branch_id' => $branch->id]);
    $pitch = Pitch::factory()->create(['branch_id' => $branch->id]);

    $fixture = Fixture::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'pitch_id' => $pitch->id, 'kickoff_at' => now()->addDays(3), 'lineup_status' => LineupStatus::None, 'lineup_version' => 0]);

    $eligible = Player::factory()->count(12)->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);
    $injured = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active, 'injured_until' => now()->addDays(5)->toDateString()]);
    $foreign = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $otherTeam->id, 'status' => PlayerStatus::Active]);

    $this->actingAs($owner)->get(route('lineup.show', $fixture))->assertOk()->assertSee($injured->name);

    $this->actingAs($owner)->put(route('lineup.update', $fixture), ['formation' => '4-3-3', 'intent' => 'draft', 'lineup_version' => 0, 'slots' => json_encode(array_pad([$injured->id], 11, null)), 'bench' => json_encode([])])->assertSessionHasErrors('slots');
    $this->actingAs($owner)->put(route('lineup.update', $fixture), ['formation' => '4-3-3', 'intent' => 'draft', 'lineup_version' => 0, 'slots' => json_encode(array_pad([$foreign->id], 11, null)), 'bench' => json_encode([])])->assertSessionHasErrors('slots');

    $partialSlots = array_pad([$eligible[0]->id, $eligible[1]->id], 11, null);
    $this->actingAs($owner)->put(route('lineup.update', $fixture), ['formation' => '4-4-2', 'intent' => 'publish', 'lineup_version' => 0, 'slots' => json_encode($partialSlots), 'bench' => json_encode([])])->assertSessionHasErrors('slots');

    $this->actingAs($owner)->put(route('lineup.update', $fixture), ['formation' => '4-4-2', 'intent' => 'draft', 'lineup_version' => 0, 'slots' => json_encode($partialSlots), 'bench' => json_encode([$eligible[2]->id])])->assertRedirect(route('lineup.show', $fixture));

    $fixture->refresh();
    expect($fixture->lineup_status)->toBe(LineupStatus::Draft)->and($fixture->lineup_version)->toBe(1)->and($fixture->lineup_updated_via)->toBe('dashboard');
    Event::assertNotDispatched(LineupPublished::class);

    $fullSlots = $eligible->take(11)->pluck('id')->all();
    $this->actingAs($owner)->put(route('lineup.update', $fixture), ['formation' => '3-5-2', 'intent' => 'publish', 'lineup_version' => 0, 'slots' => json_encode($fullSlots), 'bench' => json_encode([$eligible[11]->id])])->assertSessionHas('toast_error');

    $this->actingAs($owner)->put(route('lineup.update', $fixture), ['formation' => '3-5-2', 'intent' => 'publish', 'lineup_version' => 1, 'slots' => json_encode($fullSlots), 'bench' => json_encode([$eligible[11]->id])])->assertRedirect(route('lineup.show', $fixture));
    expect($fixture->fresh()->lineup_status)->toBe(LineupStatus::Published)->and($fixture->fresh()->lineup_version)->toBe(2);
    Event::assertDispatched(LineupPublished::class);

    $fixture->update(['kickoff_at' => now()->subMinute()]);
    $this->actingAs($owner)->put(route('lineup.update', $fixture), ['formation' => '3-5-2', 'intent' => 'draft', 'lineup_version' => 2, 'slots' => json_encode($fullSlots), 'bench' => json_encode([])])->assertSessionHas('toast_error');
});

test('player injury action sets and clears injured_until', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $player = Player::factory()->create(['branch_id' => $branch->id, 'status' => PlayerStatus::Active]);

    $this->actingAs($owner)->post(route('players.injury.update', $player), ['injured_until' => now()->addDays(7)->toDateString()])->assertRedirect();
    expect($player->fresh()->isInjured())->toBeTrue();

    $this->actingAs($owner)->post(route('players.injury.update', $player), ['injured_until' => ''])->assertRedirect();
    expect($player->fresh()->isInjured())->toBeFalse();
});
