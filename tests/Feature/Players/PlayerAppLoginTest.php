<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Players\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('enables, resets password, and disables player app login from the dashboard', function (): void {
    $admin = User::factory()->create(['is_owner' => true]);

    $player = Player::factory()->create([
        'can_login' => false,
        'player_phone' => null,
    ]);

    $this->actingAs($admin)
        ->post(route('players.app-login.update', $player), [
            'action' => 'enable',
            'player_phone' => '01099887766',
        ])
        ->assertRedirect()
        ->assertSessionHas('player_temporary_password')
        ->assertSessionHas('player_login_phone', '01099887766');

    $player->refresh();
    expect($player->can_login)->toBeTrue()
        ->and($player->player_phone)->toBe('01099887766')
        ->and($player->player_password)->not->toBeNull()
        ->and($player->player_must_change_password)->toBeTrue();

    $oldHash = $player->player_password;

    $this->actingAs($admin)
        ->post(route('players.app-login.reset', $player))
        ->assertRedirect()
        ->assertSessionHas('player_temporary_password');

    $player->refresh();
    expect($player->player_password)->not->toBe($oldHash)
        ->and(Hash::check((string) session('player_temporary_password'), (string) $player->player_password))->toBeTrue();

    $this->actingAs($admin)
        ->post(route('players.app-login.update', $player), [
            'action' => 'disable',
        ])
        ->assertRedirect();

    expect($player->fresh()->can_login)->toBeFalse();
});
