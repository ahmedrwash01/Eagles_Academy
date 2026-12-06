<?php

declare(strict_types=1);

use App\Modules\Access\Enums\PageKey;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

uses(TestCase::class);

it('documents every domain event in docs/events.md', function (): void {
    $doc = file_get_contents(base_path('docs/events.md')) ?: '';
    $missing = [];

    foreach (glob(app_path('Modules/*/Events/*.php')) ?: [] as $file) {
        $name = pathinfo($file, PATHINFO_FILENAME);
        if (! str_contains($doc, $name)) {
            $missing[] = $name;
        }
    }

    expect($missing)->toBe([]);
});

it('documents every application artisan command in docs/commands-and-schedule.md', function (): void {
    $doc = file_get_contents(base_path('docs/commands-and-schedule.md')) ?: '';
    $missing = [];

    foreach (Artisan::all() as $name => $command) {
        if (str_starts_with($command::class, 'App\\') && ! str_contains($doc, $name)) {
            $missing[] = $name;
        }
    }

    expect($missing)->toBe([]);
});

it('documents every PageKey in docs/permissions.md', function (): void {
    $doc = file_get_contents(base_path('docs/permissions.md')) ?: '';
    $missing = [];

    foreach (PageKey::cases() as $page) {
        if (! str_contains($doc, "`{$page->value}`")) {
            $missing[] = $page->value;
        }
    }

    expect($missing)->toBe([]);
});

it('documents every tagged extension contract in docs/architecture.md', function (): void {
    $doc = file_get_contents(base_path('docs/architecture.md')) ?: '';
    $contracts = [
        'ContentTab', 'SaleHandler', 'PlayerDueProvider', 'ProfileSection',
        'ProfileHeaderBadge', 'CoachCardMetric', 'DashboardWidget', 'NavBadgeProvider',
        'PlayerLedgerContributor', 'BannerTargetProvider', 'AcademySectionDefinition',
        'AutomaticNotification', 'AudienceResolver', 'ActivityRule', 'PushGateway',
    ];

    $missing = array_values(array_filter(
        $contracts,
        static fn (string $c): bool => ! str_contains($doc, $c),
    ));

    expect($missing)->toBe([]);
});

it('resolves all relative markdown links in README.md', function (): void {
    $readme = file_get_contents(base_path('README.md')) ?: '';
    preg_match_all('/\[[^\]]+\]\(([^)#]+)\)/', $readme, $matches);
    $broken = [];

    foreach ($matches[1] as $target) {
        if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://')) {
            continue;
        }
        if (! file_exists(base_path($target))) {
            $broken[] = $target;
        }
    }

    expect($broken)->toBe([]);
});
