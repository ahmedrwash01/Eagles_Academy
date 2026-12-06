<?php

declare(strict_types=1);

use App\Modules\AcademyPages\Services\SectionRegistry;
use App\Modules\Banners\Enums\BannerState;
use App\Modules\Banners\Models\Banner;
use App\Modules\Banners\Support\BannerStateResolver;
use App\Modules\Billing\Enums\PaymentMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('resolves every banner state and date boundary accurately', function (): void {
    $base = ['is_visible' => true, 'starts_on' => today()->subDay(), 'ends_on' => today()->addDay()];

    expect(BannerStateResolver::resolve(new Banner([...$base, 'is_visible' => false])))->toBe(BannerState::Stopped);
    expect(BannerStateResolver::resolve(new Banner([...$base, 'starts_on' => today()->addDay()])))->toBe(BannerState::Scheduled);
    expect(BannerStateResolver::resolve(new Banner([...$base, 'ends_on' => today()->subDay()])))->toBe(BannerState::Ended);
    expect(BannerStateResolver::resolve(new Banner([...$base, 'starts_on' => today(), 'ends_on' => today()])))->toBe(BannerState::ShownNow);
});

it('registers all 16 academy sections in group and order and supports bank transfer', function (): void {
    $registry = app(SectionRegistry::class);
    $all = $registry->all();

    expect($all)->toHaveCount(19);
    expect($all[0]->key())->toBe('header');
    expect($all[16]->key())->toBe('clothing_policy');
    expect($all[17]->key())->toBe('privacy_policy');
    expect($all[18]->key())->toBe('refund_policy');
    expect(PaymentMethod::BankTransfer->requiresAccount())->toBeTrue();
    expect(__('billing::messages.methods.bank_transfer'))->not->toBe('billing::messages.methods.bank_transfer');
});
