<?php

declare(strict_types=1);

use App\Modules\Complaints\Services\ComplaintReference;
use App\Modules\Content\Contracts\ContentTab;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Content\Services\ContentTabRegistry;
use App\Modules\Content\Services\NewsImageStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('resolves localized attributes with fallback to the other language', function (): void {
    $post = new NewsPost([
        'title_ar' => 'عنوان عربي',
        'title_en' => null,
        'body_ar' => 'نص عربي',
        'body_en' => 'English Body',
    ]);

    App::setLocale('ar');
    expect($post->title)->toBe('عنوان عربي');
    expect($post->body)->toBe('نص عربي');

    App::setLocale('en');
    expect($post->title)->toBe('عنوان عربي');
    expect($post->body)->toBe('English Body');
});

it('sorts registered content tabs by order', function (): void {
    $second = new class implements ContentTab
    {
        public function key(): string
        {
            return 'second';
        }

        public function labelKey(): string
        {
            return 'second';
        }

        public function order(): int
        {
            return 50;
        }

        public function routeName(): string
        {
            return 'content.complaints.index';
        }

        public function badge(): ?int
        {
            return 3;
        }
    };
    $first = new class implements ContentTab
    {
        public function key(): string
        {
            return 'first';
        }

        public function labelKey(): string
        {
            return 'first';
        }

        public function order(): int
        {
            return 10;
        }

        public function routeName(): string
        {
            return 'content.news.index';
        }

        public function badge(): ?int
        {
            return null;
        }
    };

    $registry = new ContentTabRegistry([$second, $first]);

    expect(array_map(fn (ContentTab $t): string => $t->key(), $registry->all()))->toBe(['first', 'second']);
    expect($registry->first()?->key())->toBe('first');
});

it('generates sequential complaint references per year', function (): void {
    $service = app(ComplaintReference::class);
    $date = Carbon::parse('2026-04-12 10:00:00');

    expect($service->next($date))->toBe('NS-0412-0001');
    expect($service->next($date))->toBe('NS-0412-0002');
});

it('stores replaces and deletes news images on public disk', function (): void {
    Storage::fake('public');
    $storage = new NewsImageStorage;

    $first = $storage->store(UploadedFile::fake()->image('one.jpg'));
    Storage::disk('public')->assertExists($first);

    $second = $storage->store(UploadedFile::fake()->image('two.png'), $first);
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);

    $storage->delete($second);
    Storage::disk('public')->assertMissing($second);
});
