<?php

declare(strict_types=1);

use App\Modules\Access\Models\User;
use App\Modules\Content\Enums\NewsCategory;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Events\NewsPublished;
use App\Modules\Content\Models\NewsPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function contentAdmin(): User
{
    return User::factory()->create(['is_owner' => true, 'is_active' => true]);
}

it('redirects content index to the first registered tab and enforces page access', function (): void {
    $staff = User::factory()->create();
    $this->actingAs($staff)->get(route('content.index'))->assertForbidden();

    $owner = contentAdmin();
    $this->actingAs($owner)
        ->get(route('content.index'))
        ->assertRedirect(route('content.news.index'));
});

it('validates english pair completeness and renders escaped news bodies', function (): void {
    $owner = contentAdmin();

    $this->actingAs($owner)
        ->post(route('content.news.store'), [
            'title_ar' => 'خبر جديد',
            'body_ar' => '<script>alert(1)</script>',
            'title_en' => 'Only English Title',
            'body_en' => '',
            'category' => NewsCategory::Academy->value,
            'status' => NewsStatus::Draft->value,
        ])
        ->assertSessionHasErrors('body_en');

    $this->actingAs($owner)
        ->post(route('content.news.store'), [
            'title_ar' => 'خبر <script>x</script>',
            'body_ar' => '<script>alert(1)</script>',
            'category' => NewsCategory::Academy->value,
            'status' => NewsStatus::Published->value,
        ])
        ->assertRedirect();

    $this->actingAs($owner)
        ->get(route('content.news.index'))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

it('publishes news with single notification dispatch and supports unpublish and delete', function (): void {
    Event::fake([NewsPublished::class]);
    Storage::fake('public');
    $owner = contentAdmin();

    $this->actingAs($owner)->post(route('content.news.store'), [
        'title_ar' => 'إعلان هام',
        'body_ar' => 'تفاصيل الإعلان',
        'category' => NewsCategory::Training->value,
        'status' => NewsStatus::Published->value,
        'notify_on_publish' => '1',
        'image' => UploadedFile::fake()->image('cover.jpg'),
    ])->assertRedirect();

    $post = NewsPost::query()->firstOrFail();
    expect($post->notified_at)->not->toBeNull();
    Storage::disk('public')->assertExists((string) $post->image_path);
    Event::assertDispatchedTimes(NewsPublished::class, 1);

    $this->actingAs($owner)->put(route('content.news.update', $post), [
        'title_ar' => 'إعلان محدث',
        'body_ar' => 'تفاصيل محدثة',
        'category' => NewsCategory::Training->value,
        'status' => NewsStatus::Published->value,
        'notify_on_publish' => '1',
    ])->assertRedirect();

    Event::assertDispatchedTimes(NewsPublished::class, 1);

    $this->actingAs($owner)->post(route('content.news.unpublish', $post))->assertRedirect();
    expect($post->fresh()->status)->toBe(NewsStatus::Draft);

    $imagePath = (string) $post->image_path;
    $this->actingAs($owner)->delete(route('content.news.destroy', $post))->assertRedirect();
    expect(NewsPost::query()->find($post->id))->toBeNull();
    Storage::disk('public')->assertMissing($imagePath);
});

it('publishes due scheduled posts via artisan command', function (): void {
    Event::fake([NewsPublished::class]);

    $due = NewsPost::factory()->create([
        'status' => NewsStatus::Scheduled,
        'published_at' => now()->subMinute(),
        'notify_on_publish' => true,
        'notified_at' => null,
    ]);
    $future = NewsPost::factory()->scheduled()->create();

    $this->artisan('content:publish-scheduled')->assertSuccessful();

    expect($due->fresh()->status)->toBe(NewsStatus::Published);
    expect($due->fresh()->notified_at)->not->toBeNull();
    expect($future->fresh()->status)->toBe(NewsStatus::Scheduled);
    Event::assertDispatchedTimes(NewsPublished::class, 1);
});
