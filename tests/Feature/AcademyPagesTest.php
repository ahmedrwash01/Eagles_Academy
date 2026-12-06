<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\AcademyPages\Actions\MoveItem;
use App\Modules\AcademyPages\Database\Seeders\AcademySectionSeeder;
use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\AcademyPages\Services\AcademyContentRepository;
use App\Modules\Access\Models\User;
use App\Modules\Forum\Models\ForumEvent;
use App\Modules\Training\Models\Pitch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('seeds 18 sections idempotently enforces visibility and computes derived counts', function (): void {
    $this->seed(AcademySectionSeeder::class);
    $this->seed(AcademySectionSeeder::class);
    expect(AcademySection::query()->count())->toBe(19);

    $branch = Branch::factory()->create();
    session(['current_branch_id' => $branch->id]);
    Pitch::factory()->count(2)->create(['branch_id' => $branch->id]);
    ForumEvent::factory()->create(['branch_id' => $branch->id, 'starts_at' => now()->addDay()]);

    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true]);
    $staff = User::factory()->create(['is_owner' => false, 'is_active' => true]);

    $this->actingAs($staff)->get(route('academy-pages.index'))->assertForbidden();
    $this->actingAs($owner)->get(route('academy-pages.index'))->assertOk();

    $header = AcademySection::query()->where('key', 'header')->firstOrFail();
    $this->actingAs($owner)
        ->post(route('academy.sections.visibility', $header), ['visible' => 0])
        ->assertRedirect();
    expect($header->fresh()->is_visible)->toBeTrue();

    $about = AcademySection::query()->where('key', 'about_us')->firstOrFail();
    $this->actingAs($owner)
        ->put(route('academy.sections.update', $about), [
            'title_ar' => 'عن الأكاديمية',
            'body_ar' => 'نص تجريبي',
            'title_en' => 'About',
            'body_en' => 'Demo text',
            'is_visible' => 1,
        ])
        ->assertRedirect();

    App::setLocale('en');
    $visible = app(AcademyContentRepository::class)->visibleSections();
    $aboutOut = collect($visible)->firstWhere('key', 'about_us');
    $pitchesOut = collect($visible)->firstWhere('key', 'pitches');
    expect($aboutOut['title'])->toBe('About');
    expect($pitchesOut['count'])->toBe(2);
});

it('validates schema items moves order and cleans up deleted images', function (): void {
    $this->seed(AcademySectionSeeder::class);
    Storage::fake('public');
    $owner = User::factory()->create(['is_owner' => true, 'is_active' => true]);

    $contact = AcademySection::query()->where('key', 'contact_numbers')->firstOrFail();
    $this->actingAs($owner)
        ->post(route('academy.items.store', $contact), [
            'title_ar' => 'البريد',
            'data' => ['kind' => 'email', 'value' => 'not-an-email'],
        ])
        ->assertSessionHasErrors('data.value');

    $sponsors = AcademySection::query()->where('key', 'sponsors')->firstOrFail();
    $this->actingAs($owner)->post(route('academy.items.store', $sponsors), [
        'title_ar' => 'راعي 1',
        'data' => ['website' => 'https://example.com'],
        'image' => UploadedFile::fake()->image('s1.png', 200, 200),
    ])->assertRedirect();

    $this->actingAs($owner)->post(route('academy.items.store', $sponsors), [
        'title_ar' => 'راعي 2',
        'data' => ['website' => 'https://example.org'],
    ])->assertRedirect();

    $items = $sponsors->items()->orderBy('sort_order')->get();
    expect($items)->toHaveCount(2);

    app(MoveItem::class)->handle($items[1], 'up');
    expect($sponsors->items()->orderBy('sort_order')->first()->id)->toBe($items[1]->id);

    $imgPath = (string) $items[0]->image_path;
    Storage::disk('public')->assertExists($imgPath);
    $this->actingAs($owner)->delete(route('academy.items.destroy', [$sponsors, $items[0]]))->assertRedirect();
    Storage::disk('public')->assertMissing($imgPath);
    expect(AcademyItem::query()->find($items[0]->id))->toBeNull();
});
