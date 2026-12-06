<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\Models\AutomaticNotificationSetting;
use App\Modules\Notifications\Services\AudienceResolverRegistry;
use App\Modules\Notifications\Services\AutomaticNotificationRegistry;
use App\Modules\Notifications\Services\TemplateRenderer;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Events\PlayerActivated;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('renders templates validates unknown placeholders and falls back to arabic', function (): void {
    $renderer = app(TemplateRenderer::class);
    $rule = app(AutomaticNotificationRegistry::class)->find('activation');
    expect($rule)->not->toBeNull();

    expect($renderer->unknownPlaceholders('Hello :player', $rule->placeholders()))->toBe([]);
    expect($renderer->unknownPlaceholders('Hello :player :secret', $rule->placeholders()))->toBe(['secret']);

    $setting = new AutomaticNotificationSetting([
        'key' => 'activation',
        'title_ar' => 'تفعيل :player',
        'body_ar' => 'أهلاً :player',
        'title_en' => null,
        'body_en' => null,
    ]);
    $player = new Player(['name' => 'أحمد']);
    $rendered = $renderer->render($rule, $setting, new PlayerActivated($player), ['player' => 'أحمد']);

    expect($rendered['title_ar'])->toBe('تفعيل أحمد');
    expect($rendered['body_ar'])->toBe('أهلاً أحمد');
    expect($rendered['title_en'])->not->toBeEmpty();
});

it('resolves distinct audiences counts guardian with two children once and scopes by branch', function (): void {
    $branchA = Branch::factory()->create();
    $branchB = Branch::factory()->create();
    $guardian = Guardian::factory()->create(['locale' => 'en']);
    $team = Team::factory()->create(['branch_id' => $branchA->id]);

    Player::factory()->create(['branch_id' => $branchA->id, 'guardian_id' => $guardian->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);
    Player::factory()->create(['branch_id' => $branchA->id, 'guardian_id' => $guardian->id, 'team_id' => $team->id, 'status' => PlayerStatus::Active]);
    Player::factory()->create(['branch_id' => $branchB->id, 'status' => PlayerStatus::Active]);

    $registry = app(AudienceResolverRegistry::class);
    $parents = $registry->get('parents');
    $teamRes = $registry->get('team');

    expect($parents->count(new AudienceSpec('parents', [], $branchA->id)))->toBe(1);
    expect($parents->resolve(new AudienceSpec('parents', [], $branchA->id)))->toHaveCount(1);
    expect($teamRes->count(new AudienceSpec('team', ['team_id' => $team->id], $branchA->id)))->toBe(3);

    $p = Player::query()->where('branch_id', $branchA->id)->firstOrFail();
    Subscription::factory()->create([
        'player_id' => $p->id,
        'status' => SubscriptionStatus::Unpaid,
        'due_on' => today()->subDays(20),
    ]);
    expect($registry->get('late_payers')->count(new AudienceSpec('late_payers', [], $branchA->id)))->toBe(1);
});
