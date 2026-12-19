<?php

declare(strict_types=1);

use App\Models\Device;
use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentAccountType;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Ratings\Models\RatingCriterion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('returns health and localized app config', function (): void {
    $branch = Branch::factory()->create([
        'name_ar' => 'فرع العبور',
        'name_en' => 'Obour Branch',
        'is_active' => true,
    ]);

    RatingCriterion::factory()->create([
        'name_ar' => 'المهارات الفنية',
        'name_en' => 'Technical skills',
    ]);

    PaymentAccount::factory()->create([
        'type' => PaymentAccountType::Instapay,
        'provider_label' => 'Al-Nosour InstaPay',
        'account_name' => 'Al-Nosour',
        'account_identifier' => 'nosour@instapay',
        'instructions_ar' => 'حوّل المبلغ وارفع الإيصال',
        'instructions_en' => 'Transfer and upload receipt',
        'is_active' => true,
        'show_in_app' => true,
    ]);

    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertJsonPath('data.status', 'ok');

    $this->getJson('/api/v1/app/config', ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.academy.name', 'Al-Nosour Football Academy')
        ->assertJsonPath('data.branches.0.id', (string) $branch->id)
        ->assertJsonPath('data.branches.0.name', 'Obour Branch')
        ->assertJsonPath('data.evaluation_criteria.0.name', 'Technical skills')
        ->assertJsonPath('data.manual_payment_accounts.0.instructions', 'Transfer and upload receipt')
        ->assertJsonStructure([
            'data' => [
                'academy' => ['name', 'logo', 'values'],
                'welcome' => ['image', 'slogan'],
                'branches',
                'registration' => ['min_age', 'max_age', 'kit_sizes', 'health_certificate_required'],
                'payment_methods',
                'manual_payment_accounts',
                'cash_at_academy',
                'proof_rules',
                'evaluation_criteria',
                'about_app',
                'min_app_version',
                'maintenance' => ['enabled', 'message'],
            ],
        ]);
});

it('registers a guardian and player, allows adding another child, and supports me/logout/devices', function (): void {
    Storage::fake('local');

    $branch = Branch::factory()->create(['is_active' => true]);

    $response = $this->post('/api/v1/auth/register', [
        'player_name' => 'Youssef Ahmed',
        'age' => 11,
        'kit_size' => 12,
        'position' => 'midfielder',
        'branch' => $branch->id,
        'parent_name' => 'Ahmed Mahmoud',
        'parent_phone' => '01001234567',
        'password' => 'secret123',
        'health_certificate' => UploadedFile::fake()->create('cert.pdf', 100, 'application/pdf'),
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.user.role', 'parent')
        ->assertJsonPath('data.user.status', 'inactive')
        ->assertJsonPath('data.user.players.0.name', 'Youssef Ahmed');

    $token = (string) $response->json('data.token');

    $this->withToken($token)
        ->post('/api/v1/players', [
            'player_name' => 'Omar Ahmed',
            'age' => 9,
            'kit_size' => 10,
            'position' => 'forward',
            'branch' => $branch->id,
            'health_certificate' => UploadedFile::fake()->create('cert2.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Omar Ahmed');

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonCount(2, 'data.players');

    $this->withToken($token)
        ->postJson('/api/v1/devices', [
            'token' => 'fcm-token-123',
            'platform' => 'android',
            'language' => 'ar',
        ])
        ->assertCreated();

    expect(Device::query()->where('fcm_token', 'fcm-token-123')->exists())->toBeTrue();

    $this->withToken($token)
        ->deleteJson('/api/v1/devices/fcm-token-123')
        ->assertOk()
        ->assertJsonStructure(['message']);

    expect(Device::query()->where('fcm_token', 'fcm-token-123')->exists())->toBeFalse();

    $this->withToken($token)
        ->postJson('/api/v1/auth/logout')
        ->assertOk()
        ->assertJsonStructure(['message']);
});

it('logs in parent, enabled player, and coach with role checks', function (): void {
    $guardian = Guardian::factory()->create([
        'phone' => '01011112222',
        'password' => 'secret123',
    ]);

    $player = Player::factory()->create([
        'guardian_id' => $guardian->id,
        'status' => PlayerStatus::Active,
        'can_login' => true,
        'player_phone' => '01033334444',
        'player_password' => 'playerpass',
    ]);

    $coachUser = User::factory()->create([
        'phone' => '01055556666',
        'password' => 'coachpass',
        'is_active' => true,
    ]);
    Coach::factory()->create([
        'user_id' => $coachUser->id,
        'phone' => '01055556666',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'phone' => '01011112222',
        'password' => 'secret123',
        'role' => 'parent',
    ])->assertOk()->assertJsonPath('data.user.role', 'parent');

    $this->postJson('/api/v1/auth/login', [
        'phone' => '01033334444',
        'password' => 'playerpass',
        'role' => 'player',
    ])->assertOk()
        ->assertJsonPath('data.user.role', 'player')
        ->assertJsonPath('data.user.players.0.id', (string) $player->id);

    $this->postJson('/api/v1/auth/login', [
        'phone' => '01055556666',
        'password' => 'coachpass',
        'role' => 'coach',
    ])->assertOk()->assertJsonPath('data.user.role', 'coach');

    $this->postJson('/api/v1/auth/login', [
        'phone' => '01011112222',
        'password' => 'secret123',
        'role' => 'coach',
    ])->assertUnprocessable()->assertJsonValidationErrors(['role']);
});

it('resets password using fixed verification code 123456 after forgot request', function (): void {
    Guardian::factory()->create([
        'phone' => '01099887766',
        'password' => 'OldPass123!',
    ]);

    $this->postJson('/api/v1/auth/password/forgot', [
        'phone' => '01099887766',
    ])->assertOk()->assertJsonPath('data.sent', true);

    $this->postJson('/api/v1/auth/password/reset', [
        'phone' => '01099887766',
        'code' => '123456',
        'password' => 'NewPass123!',
        'password_confirmation' => 'NewPass123!',
    ])->assertOk()->assertJsonPath('data.reset', true);

    $this->postJson('/api/v1/auth/login', [
        'phone' => '01099887766',
        'password' => 'NewPass123!',
        'role' => 'parent',
    ])->assertOk()->assertJsonPath('data.user.role', 'parent');
});

it('deletes authenticated guardian account and revokes tokens', function (): void {
    $guardian = Guardian::factory()->create([
        'phone' => '01077665544',
        'password' => 'Secret123!',
    ]);

    $token = $guardian->createToken('mobile-parent', ['role:parent'])->plainTextToken;

    $this->withToken($token)
        ->deleteJson('/api/v1/auth/account')
        ->assertOk()
        ->assertJsonStructure(['message']);

    expect($guardian->fresh()->password)->toBeNull();

    $this->postJson('/api/v1/auth/login', [
        'phone' => '01077665544',
        'password' => 'Secret123!',
        'role' => 'parent',
    ])->assertUnprocessable();
});
