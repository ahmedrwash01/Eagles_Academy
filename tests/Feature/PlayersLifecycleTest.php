<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Players\Enums\KitItem;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\TransferType;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('creating player validates rules, reuses guardian by phone, and activates when requested', function (): void {
    Storage::fake('private');
    app(SettingsRepository::class)->set(SettingKey::HealthCertificateRequired, true);

    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $team = Team::factory()->create(['branch_id' => $branch->id]);

    $existingGuardian = Guardian::factory()->create(['name' => 'Original Name', 'phone' => '01012345678', 'address' => 'Original Address']);
    Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $team->id, 'jersey_number' => 9]);

    $this->actingAs($owner)->post(route('players.store'), [
        'name' => 'Invalid Kid',
        'birth_date' => now()->subYears(2)->toDateString(),
        'team_id' => $team->id,
        'jersey_number' => 9,
        'guardian_phone' => '01012345678',
        'guardian_name' => 'Overwritten Name',
        'activate_now' => '1',
    ])->assertSessionHasErrors(['birth_date', 'jersey_number', 'health_certificate']);

    $response = $this->actingAs($owner)->post(route('players.store'), [
        'name' => 'Valid Kid',
        'birth_date' => now()->subYears(10)->toDateString(),
        'position' => 'midfielder',
        'team_id' => $team->id,
        'jersey_number' => 14,
        'kit_size' => 10,
        'guardian_phone' => '01012345678',
        'guardian_name' => 'Should Not Overwrite',
        'guardian_address' => 'Should Not Overwrite',
        'health_certificate' => UploadedFile::fake()->image('cert.png'),
        'activate_now' => '1',
    ]);

    $created = Player::query()->where('name', 'Valid Kid')->firstOrFail();
    $response->assertRedirect(route('players.show', $created));

    expect($created->status)->toBe(PlayerStatus::Active)
        ->and($created->guardian_id)->toBe($existingGuardian->id)
        ->and($existingGuardian->fresh()?->name)->toBe('Original Name')
        ->and($created->transfers()->where('type', TransferType::Joined)->exists())->toBeTrue()
        ->and($created->kitDeliveries()->count())->toBe(count(KitItem::cases()));

    $jacket = $created->kitDeliveries()->where('item', KitItem::Jacket)->first();
    expect($jacket?->available_from)->not->toBeNull();
});

test('updating player team automatically records a team change transfer', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $teamA = Team::factory()->create(['branch_id' => $branch->id]);
    $teamB = Team::factory()->create(['branch_id' => $branch->id]);
    $player = Player::factory()->create(['branch_id' => $branch->id, 'team_id' => $teamA->id]);

    $this->actingAs($owner)->put(route('players.update', $player), [
        'name' => $player->name,
        'birth_date' => $player->birth_date->format('Y-m-d'),
        'team_id' => $teamB->id,
        'guardian_phone' => $player->guardian->phone,
        'guardian_name' => $player->guardian->name,
    ])->assertRedirect(route('players.show', $player));

    expect($player->fresh()?->team_id)->toBe($teamB->id)
        ->and($player->transfers()->where('type', TransferType::TeamChange)->where('from_team_id', $teamA->id)->where('to_team_id', $teamB->id)->exists())->toBeTrue();
});

test('activating player creates joined transfer and kit rows', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $player = Player::factory()->pending()->create(['branch_id' => $branch->id, 'health_certificate_path' => 'certificates/x.png']);

    $this->actingAs($owner)->post(route('players.activate', $player))->assertSessionHas('success');

    expect($player->fresh()?->status)->toBe(PlayerStatus::Active)
        ->and($player->transfers()->where('type', TransferType::Joined)->exists())->toBeTrue()
        ->and($player->kitDeliveries()->count())->toBe(3);
});
