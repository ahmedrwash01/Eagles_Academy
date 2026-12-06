<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\Pitch;
use App\Modules\Trips\Models\Trip;

it('returns 404 when accessing another branch records across modules', function (): void {
    $branch1 = Branch::query()->create(['name_ar' => 'فرع 1', 'name_en' => 'Branch 1', 'is_active' => true]);
    $branch2 = Branch::query()->create(['name_ar' => 'فرع 2', 'name_en' => 'Branch 2', 'is_active' => true]);

    $user1 = User::factory()->create(['is_owner' => true, 'branch_id' => $branch1->id]);

    $player2 = Player::factory()->create(['branch_id' => $branch2->id]);
    $coach2 = Coach::factory()->create(['branch_id' => $branch2->id]);
    $team2 = Team::factory()->create(['branch_id' => $branch2->id]);
    $pitch2 = Pitch::factory()->create(['branch_id' => $branch2->id]);
    $fixture2 = Fixture::factory()->create(['branch_id' => $branch2->id, 'team_id' => $team2->id]);
    $complaint2 = Complaint::query()->create([
        'branch_id' => $branch2->id,
        'reference' => 'CMP-2026-9999',
        'subject' => 'Test',
        'body' => 'Body',
    ]);
    $trip2 = Trip::factory()->create(['branch_id' => $branch2->id, 'created_by' => $user1->id]);

    $this->actingAs($user1)->get(route('players.show', $player2))->assertNotFound();
    $this->actingAs($user1)->get(route('coaches.edit', $coach2))->assertNotFound();
    $this->actingAs($user1)->get(route('teams.edit', $team2))->assertNotFound();
    $this->actingAs($user1)->get(route('pitches.edit', $pitch2))->assertNotFound();
    $this->actingAs($user1)->get(route('lineup.show', $fixture2))->assertNotFound();
    $this->actingAs($user1)->post(route('content.complaints.reply', $complaint2), ['body' => 'hi'])->assertNotFound();
    $this->actingAs($user1)->delete(route('content.trips.destroy', $trip2))->assertNotFound();
});
