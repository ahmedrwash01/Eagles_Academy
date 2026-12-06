<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Banners\Enums\BannerAudience;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Banners\Models\Banner;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Content\Enums\NewsCategory;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Models\PosShift;
use App\Modules\Settings\Actions\ToggleBranch;
use App\Modules\Tournaments\Models\CompetitionStanding;
use App\Modules\Training\Actions\RecordFixtureResult;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('B-001: auto-syncs academy standings when a fixture result is recorded', function (): void {
    $branch = Branch::query()->create(['name_ar' => 'الفرع', 'name_en' => 'Main', 'is_active' => true]);
    $team = Team::factory()->create(['branch_id' => $branch->id, 'name_ar' => 'فريق أ', 'name_en' => 'Team A']);
    $competition = Competition::query()->create(['name_ar' => 'بطولة', 'name_en' => 'Cup']);
    CompetitionStanding::query()->create([
        'competition_id' => $competition->id, 'team_name' => $team->name_ar, 'team_id' => $team->id,
        'played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'goals_for' => 0, 'goals_against' => 0, 'points' => 0,
    ]);
    $fixture = Fixture::factory()->create([
        'branch_id' => $branch->id, 'team_id' => $team->id,
        'competition_id' => $competition->id, 'kickoff_at' => now()->subHour(),
    ]);

    app(RecordFixtureResult::class)->handle($fixture, 3, 1);

    $standing = CompetitionStanding::query()
        ->where('competition_id', $competition->id)->where('team_id', $team->id)->first();

    expect($standing)->not->toBeNull()
        ->and($standing?->played)->toBe(1)
        ->and($standing?->won)->toBe(1)
        ->and($standing?->goals_for)->toBe(3)
        ->and($standing?->goals_against)->toBe(1)
        ->and($standing?->points)->toBe(3);
});

it('G-011: blocks deactivating a branch with active players, open POS shift, or upcoming sessions/fixtures', function (): void {
    $branch1 = Branch::query()->create(['name_ar' => 'الأول', 'name_en' => 'First', 'is_active' => true]);
    $branch2 = Branch::query()->create(['name_ar' => 'الثاني', 'name_en' => 'Second', 'is_active' => true]);
    $toggle = app(ToggleBranch::class);

    $player = Player::factory()->create(['branch_id' => $branch2->id, 'status' => PlayerStatus::Active]);
    expect(fn () => $toggle->handle($branch2))->toThrow(DomainException::class);

    $player->update(['status' => PlayerStatus::Suspended]);
    $user = User::factory()->create(['branch_id' => $branch2->id]);
    $shift = PosShift::query()->create([
        'branch_id' => $branch2->id, 'cashier_id' => $user->id,
        'opened_at' => now(), 'opening_balance' => '100.00',
    ]);
    expect(fn () => $toggle->handle($branch2))->toThrow(DomainException::class);

    $shift->update(['closed_at' => now(), 'closed_by' => $user->id]);
    $coach = Coach::factory()->create(['branch_id' => $branch2->id]);
    $session = TrainingSession::query()->create([
        'branch_id' => $branch2->id, 'coach_id' => $coach->id, 'type' => SessionType::Team,
        'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(),
    ]);
    expect(fn () => $toggle->handle($branch2))->toThrow(DomainException::class);

    $session->update(['cancelled_at' => now()]);
    $team = Team::factory()->create(['branch_id' => $branch2->id]);
    $fixture = Fixture::factory()->create([
        'branch_id' => $branch2->id, 'team_id' => $team->id, 'kickoff_at' => now()->addDays(2),
    ]);
    expect(fn () => $toggle->handle($branch2))->toThrow(DomainException::class);

    $fixture->update(['cancelled_at' => now()]);
    $toggle->handle($branch2);
    expect($branch2->fresh()?->is_active)->toBeFalse()
        ->and($branch1->fresh()?->is_active)->toBeTrue();
});

it('G-012: branch-scopes NewsPost and Banner for non-owners', function (): void {
    Storage::fake('public');

    $branch1 = Branch::query()->create(['name_ar' => 'الأول', 'name_en' => 'First', 'is_active' => true]);
    $branch2 = Branch::query()->create(['name_ar' => 'الثاني', 'name_en' => 'Second', 'is_active' => true]);
    $owner = User::factory()->create(['is_owner' => true, 'branch_id' => $branch1->id]);
    $staff = User::factory()->create(['is_owner' => false, 'branch_id' => $branch1->id]);

    UserPageAccess::query()->create(['user_id' => $staff->id, 'page' => PageKey::Content->value]);
    UserPageAccess::query()->create(['user_id' => $staff->id, 'page' => PageKey::Banners->value]);

    $this->actingAs($staff)->post(route('content.news.store'), [
        'title_ar' => 'خبر فرع',
        'body_ar' => 'محتوى الخبر',
        'category' => NewsCategory::Academy->value,
        'status' => NewsStatus::Draft->value,
    ])->assertRedirect();

    $ownNews = NewsPost::query()->where('title_ar', 'خبر فرع')->firstOrFail();
    expect($ownNews->branch_id)->toBe($branch1->id);

    $academyNews = NewsPost::factory()->create(['author_id' => $owner->id, 'branch_id' => null]);
    $otherNews = NewsPost::factory()->create(['author_id' => $owner->id, 'branch_id' => $branch2->id]);

    $this->actingAs($staff)->delete(route('content.news.destroy', $academyNews))->assertForbidden();
    $this->actingAs($staff)->delete(route('content.news.destroy', $otherNews))->assertForbidden();
    $this->actingAs($staff)->delete(route('content.news.destroy', $ownNews))->assertRedirect();

    $this->actingAs($staff)->post(route('banners.store'), [
        'title_ar' => 'بانر فرع',
        'subtitle_ar' => 'وصف',
        'image' => UploadedFile::fake()->image('banner.jpg', 1200, 600),
        'target_type' => BannerTarget::None->value,
        'audience' => BannerAudience::All->value,
        'starts_on' => now()->toDateString(),
        'ends_on' => now()->addDays(7)->toDateString(),
    ])->assertRedirect();

    $ownBanner = Banner::query()->where('title_ar', 'بانر فرع')->firstOrFail();
    expect($ownBanner->branch_id)->toBe($branch1->id);

    $academyBanner = Banner::factory()->create(['created_by' => $owner->id, 'branch_id' => null]);
    $otherBanner = Banner::factory()->create(['created_by' => $owner->id, 'branch_id' => $branch2->id]);

    $this->actingAs($staff)->delete(route('banners.destroy', $academyBanner))->assertForbidden();
    $this->actingAs($staff)->delete(route('banners.destroy', $otherBanner))->assertForbidden();
    $this->actingAs($staff)->delete(route('banners.destroy', $ownBanner))->assertRedirect();
});
