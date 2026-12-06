<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Shared\Database\Seeders\DemoDataSeeder;
use Database\Seeders\ProductionSeeder;

it('runs ProductionSeeder idempotently twice without duplicating records', function (): void {
    $this->seed(ProductionSeeder::class);
    $firstBranches = Branch::query()->count();

    $this->seed(ProductionSeeder::class);
    expect(Branch::query()->count())->toBe($firstBranches);
});

it('runs app:health command and token-protects /health endpoint', function (): void {
    $this->artisan('app:health')->assertSuccessful();

    config()->set('app.health_token', 'secret-health-token');

    $this->getJson(route('app.health'))->assertForbidden();
    $this->getJson(route('app.health'), ['X-Health-Token' => 'secret-health-token'])
        ->assertOk()
        ->assertJsonPath('ok', true);
});

it('refuses DemoDataSeeder outside local and staging', function (): void {
    expect(fn () => app(DemoDataSeeder::class)->run())
        ->toThrow(RuntimeException::class);
});
