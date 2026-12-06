<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Banners\Actions\MoveBanner;
use App\Modules\Banners\Actions\RecordBannerClick;
use App\Modules\Banners\Actions\RecordBannerView;
use App\Modules\Banners\Enums\BannerAudience;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Banners\Models\Banner;
use App\Modules\Banners\Services\BannerRepository;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Models\Payment;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('validates banner image ratio target providers and records ad payment once', function (): void {
    Storage::fake('public');
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true, 'branch_id' => $branch->id]);
    $news = NewsPost::factory()->create(['status' => NewsStatus::Published]);

    $this->actingAs($owner)->post(route('banners.store'), [
        'title_ar' => 'بانر صغير',
        'subtitle_ar' => 'وصف',
        'image' => UploadedFile::fake()->image('small.jpg', 500, 250),
        'target_type' => BannerTarget::None->value,
        'audience' => BannerAudience::All->value,
        'starts_on' => today()->toDateString(),
        'ends_on' => today()->addDays(5)->toDateString(),
    ])->assertSessionHasErrors('image');

    $this->actingAs($owner)->post(route('banners.store'), [
        'title_ar' => 'إعلان نايل',
        'subtitle_ar' => 'خصم خاص',
        'image' => UploadedFile::fake()->image('banner.jpg', 1200, 600),
        'target_type' => BannerTarget::News->value,
        'target_id' => $news->id,
        'audience' => BannerAudience::All->value,
        'starts_on' => today()->toDateString(),
        'ends_on' => today()->addDays(10)->toDateString(),
        'advertiser' => 'Nile Sports',
        'ad_value' => '2400.00',
        'is_visible' => '1',
    ])->assertRedirect();

    $banner = Banner::query()->firstOrFail();
    Storage::disk('public')->assertExists($banner->image_path);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->post(route('banners.ad-payment', $banner), ['method' => PaymentMethod::BankTransfer->value])
        ->assertRedirect();

    $banner->refresh();
    expect($banner->payment_id)->not->toBeNull();
    expect(Payment::withoutBranchScope()->whereKey($banner->payment_id)->first()?->purpose)->toBe(PaymentPurpose::Banner);

    $this->actingAs($owner)
        ->withSession(['current_branch_id' => $branch->id])
        ->post(route('banners.ad-payment', $banner), ['method' => PaymentMethod::Cash->value])
        ->assertSessionHas('error');
});

it('orders filters increments counters and deletes banner images', function (): void {
    Storage::fake('public');
    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true]);
    $staff = User::factory()->create(['is_owner' => false, 'is_active' => true]);

    $this->actingAs($staff)->get(route('banners.index'))->assertForbidden();

    $b1 = Banner::factory()->create(['sort_order' => 1, 'audience' => BannerAudience::All, 'is_visible' => true]);
    $b2 = Banner::factory()->create(['sort_order' => 2, 'audience' => BannerAudience::Coaches, 'is_visible' => true]);

    app(MoveBanner::class)->handle($b2, 'up');
    expect($b2->fresh()->sort_order)->toBe(1);

    $activeParents = app(BannerRepository::class)->activeFor(BannerAudience::ParentsPlayers);
    expect($activeParents)->toHaveCount(1);
    expect($activeParents[0]['id'])->toBe($b1->id);

    app(RecordBannerView::class)->handle($b1);
    app(RecordBannerClick::class)->handle($b1);
    expect($b1->fresh()->views_count)->toBe(1);
    expect($b1->fresh()->clicks_count)->toBe(1);

    $file = UploadedFile::fake()->image('del.jpg', 1200, 600)->store('banners', 'public');
    $b1->update(['image_path' => $file]);
    $this->actingAs($owner)->delete(route('banners.destroy', $b1))->assertRedirect();
    Storage::disk('public')->assertMissing($file);
    expect(Banner::query()->find($b1->id))->toBeNull();
});
