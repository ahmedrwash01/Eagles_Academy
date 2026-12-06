<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Billing\Events\SubscriptionReminderRequested;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Events\PlayerActivated;
use App\Modules\Players\Events\PlayerRejected;
use App\Modules\Players\Models\Player;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

test('activate player succeeds with certificate, refuses missing certificate when required, and refuses non-pending', function (): void {
    Event::fake([PlayerActivated::class]);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    app(SettingsRepository::class)->set(SettingKey::HealthCertificateRequired, true);

    $noCert = Player::factory()->pending()->create(['branch_id' => $branch->id, 'health_certificate_path' => null]);

    $this->actingAs($owner)
        ->post(route('players.activate', $noCert))
        ->assertSessionHas('error');
    expect($noCert->fresh()?->status)->toBe(PlayerStatus::Pending);

    $withCert = Player::factory()->pending()->create(['branch_id' => $branch->id, 'health_certificate_path' => 'certificates/a.png']);

    $this->actingAs($owner)
        ->post(route('players.activate', $withCert))
        ->assertSessionHas('success');
    expect($withCert->fresh()?->status)->toBe(PlayerStatus::Active)
        ->and($withCert->fresh()?->activated_at)->not->toBeNull();
    Event::assertDispatched(PlayerActivated::class);

    $this->actingAs($owner)
        ->post(route('players.activate', $withCert))
        ->assertSessionHas('error');
});

test('reject player sets rejected status and reason', function (): void {
    Event::fake([PlayerRejected::class]);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $player = Player::factory()->pending()->create(['branch_id' => $branch->id]);

    $this->actingAs($owner)
        ->post(route('players.reject', $player), ['reason' => 'Incomplete documents'])
        ->assertSessionHas('success');

    expect($player->fresh()?->status)->toBe(PlayerStatus::Rejected)
        ->and($player->fresh()?->rejection_reason)->toBe('Incomplete documents');
    Event::assertDispatched(PlayerRejected::class);
});

test('remind subscription enforces 24h cooldown and dispatches event', function (): void {
    Event::fake([SubscriptionReminderRequested::class]);
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $player = Player::factory()->create(['branch_id' => $branch->id]);
    $subscription = Subscription::factory()->create(['player_id' => $player->id, 'last_reminded_at' => null]);

    $this->actingAs($owner)
        ->post(route('subscriptions.remind', $subscription))
        ->assertSessionHas('success');
    Event::assertDispatched(SubscriptionReminderRequested::class);

    $this->actingAs($owner)
        ->post(route('subscriptions.remind', $subscription))
        ->assertSessionHas('error');
});

test('health certificate route streams file for authorized user, returns 404 when missing, and 403 when forbidden', function (): void {
    Storage::fake('private');
    Storage::disk('private')->put('certificates/test.png', 'png-bytes');

    $branch = Branch::factory()->create();
    $allowedUser = User::factory()->create(['branch_id' => $branch->id]);
    UserPageAccess::query()->create(['user_id' => $allowedUser->id, 'page' => PageKey::Players]);

    $deniedUser = User::factory()->create(['branch_id' => $branch->id]);
    UserPageAccess::query()->create(['user_id' => $deniedUser->id, 'page' => PageKey::Home]);

    $playerWithCert = Player::factory()->pending()->create([
        'branch_id' => $branch->id,
        'health_certificate_path' => 'certificates/test.png',
    ]);
    $playerWithoutCert = Player::factory()->pending()->create([
        'branch_id' => $branch->id,
        'health_certificate_path' => null,
    ]);

    $this->actingAs($allowedUser)
        ->get(route('players.health-certificate.show', $playerWithCert))
        ->assertOk();

    $this->actingAs($allowedUser)
        ->get(route('players.health-certificate.show', $playerWithoutCert))
        ->assertNotFound();

    $this->actingAs($deniedUser)
        ->get(route('players.health-certificate.show', $playerWithCert))
        ->assertForbidden();
});
