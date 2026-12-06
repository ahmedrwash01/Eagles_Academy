<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\TransferType;
use App\Modules\Players\Events\HealthCertificateUpdateRequested;
use App\Modules\Players\Models\KitDelivery;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

test('profile actions: suspend, reactivate, password reset, transfers, kit toggle, certificate review and update request', function (): void {
    Event::fake([HealthCertificateUpdateRequested::class]);
    Storage::fake('private');
    Storage::disk('private')->put('certificates/p.png', 'bytes');

    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $teamB = Team::factory()->create(['branch_id' => $branch->id]);
    $player = Player::factory()->create([
        'branch_id' => $branch->id,
        'status' => PlayerStatus::Active,
        'health_certificate_path' => 'certificates/p.png',
    ]);
    $kit = KitDelivery::factory()->create(['player_id' => $player->id, 'item' => KitItem::Training, 'delivered_at' => null]);

    $this->actingAs($owner)->post(route('players.reactivate', $player))->assertSessionHas('error');
    $this->actingAs($owner)->post(route('players.suspend', $player), ['reason' => 'Discipline'])->assertSessionHas('success');
    expect($player->fresh()?->status)->toBe(PlayerStatus::Suspended)
        ->and($player->fresh()?->suspension_reason)->toBe('Discipline');

    $this->actingAs($owner)->post(route('players.reactivate', $player))->assertSessionHas('success');
    expect($player->fresh()?->status)->toBe(PlayerStatus::Active);

    $reset = $this->actingAs($owner)->post(route('players.password.reset', $player));
    $reset->assertSessionHas('temporary_password');
    $plain = (string) session('temporary_password');
    $guardian = $player->guardian->fresh();
    expect(strlen($plain))->toBe(10)
        ->and($guardian?->must_change_password)->toBeTrue()
        ->and(Hash::check($plain, (string) $guardian?->password))->toBeTrue();

    $this->actingAs($owner)->post(route('players.transfers.store', $player), [
        'type' => TransferType::TeamChange->value,
        'title' => 'Promoted to U-14',
        'occurred_on' => now()->toDateString(),
        'to_team_id' => $teamB->id,
    ])->assertSessionHas('success');
    expect($player->fresh()?->team_id)->toBe($teamB->id);

    $this->actingAs($owner)->patch(route('players.kit.update', [$player, $kit]), ['delivered' => '1'])->assertSessionHas('success');
    expect($kit->fresh()?->delivered_at)->not->toBeNull();
    $this->actingAs($owner)->patch(route('players.kit.update', [$player, $kit]), ['delivered' => '0'])->assertSessionHas('success');
    expect($kit->fresh()?->delivered_at)->toBeNull();

    $this->actingAs($owner)->post(route('players.health-certificate.review', $player))->assertSessionHas('success');
    expect($player->fresh()?->health_certificate_reviewed_at)->not->toBeNull();

    $this->actingAs($owner)->post(route('players.health-certificate.request-update', $player))->assertSessionHas('success');
    expect($player->fresh()?->health_certificate_update_requested_at)->not->toBeNull();
    Event::assertDispatched(HealthCertificateUpdateRequested::class);
});

test('profile respects section access permissions and branch scope returns 404 for other branches', function (): void {
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();

    $staff = User::factory()->create(['branch_id' => $branchA->id]);
    UserPageAccess::query()->create(['user_id' => $staff->id, 'page' => PageKey::Players]);

    $playerA = Player::factory()->create(['branch_id' => $branchA->id]);
    $playerB = Player::factory()->create(['branch_id' => $branchB->id]);

    $this->actingAs($staff)->get(route('players.show', $playerA))
        ->assertOk()
        ->assertSee(__('players::profile.personal.title'))
        ->assertDontSee(__('billing::messages.ledger.title'));

    UserPageAccess::query()->create(['user_id' => $staff->id, 'page' => PageKey::Subscriptions]);

    $this->actingAs($staff)->get(route('players.show', $playerA))
        ->assertOk()
        ->assertSee(__('billing::messages.ledger.title'));

    $this->actingAs($staff)->get(route('players.show', $playerB))->assertNotFound();
});
