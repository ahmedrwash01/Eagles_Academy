<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Forum\Enums\EventStatus;
use App\Modules\Forum\Events\ForumEventPublished;
use App\Modules\Forum\Models\ForumEvent;
use App\Modules\Training\Models\Fixture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

it('creates publishes cancels and isolates forum events with single notification', function (): void {
    Event::fake([ForumEventPublished::class]);
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();
    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true]);

    ForumEvent::factory()->create(['branch_id' => $branchB->id, 'title_ar' => 'حدث فرع آخر']);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branchA->id])
        ->post(route('content.forum.store'), [
            'title_ar' => 'ندوة أولياء الأمور',
            'description_ar' => 'تفاصيل الندوة',
            'location_ar' => 'القاعة الرئيسية',
            'starts_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'status' => EventStatus::Published->value,
            'notify_on_publish' => '1',
        ])
        ->assertRedirect();

    $event = ForumEvent::withoutBranchScope()->where('title_ar', 'ندوة أولياء الأمور')->firstOrFail();
    expect($event->notified_at)->not->toBeNull();
    Event::assertDispatchedTimes(ForumEventPublished::class, 1);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branchA->id])
        ->get(route('content.forum.index'))
        ->assertOk()
        ->assertSee('ندوة أولياء الأمور')
        ->assertDontSee('حدث فرع آخر');

    $this->actingAs($owner)->post(route('content.forum.cancel', $event))->assertRedirect();
    expect($event->fresh()->status)->toBe(EventStatus::Cancelled);
});

it('manages tournaments standings sync results transfers and renders all five tabs', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true]);
    $team = Team::factory()->create(['branch_id' => $branch->id]);
    $comp = Competition::factory()->create(['name_ar' => 'دوري المنطقة', 'name_en' => 'Area League']);

    $pastFixture = Fixture::factory()->create([
        'branch_id' => $branch->id,
        'team_id' => $team->id,
        'competition_id' => $comp->id,
        'kickoff_at' => now()->subDays(2),
    ]);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->put(route('content.tournaments.standings.update', $comp), [
            'rows' => [
                ['team_name' => $team->name_ar, 'team_id' => $team->id, 'played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'goals_for' => 0, 'goals_against' => 0],
                ['team_name' => 'نادي الشمس', 'team_id' => null, 'played' => 1, 'won' => 1, 'drawn' => 0, 'lost' => 0, 'goals_for' => 2, 'goals_against' => 0],
            ],
        ])
        ->assertRedirect();

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->put(route('content.tournaments.results.update', [$comp, $pastFixture]), [
            'our_score' => 3,
            'opponent_score' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->post(route('content.tournaments.standings.sync', $comp))
        ->assertRedirect();

    $academyStanding = $comp->standings()->where('team_id', $team->id)->firstOrFail();
    expect($academyStanding->points)->toBe(3);
    expect($academyStanding->goals_for)->toBe(3);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->get(route('content.tournaments.index'))
        ->assertOk()
        ->assertSee(__('content::messages.tabs.news'))
        ->assertSee(__('tournaments::messages.tabs.tournaments'))
        ->assertSee(__('trips::messages.tabs.trips'))
        ->assertSee(__('forum::messages.tabs.forum'))
        ->assertSee(__('complaints::messages.tabs.complaints'));
});
