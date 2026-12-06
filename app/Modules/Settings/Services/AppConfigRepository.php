<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Modules\Academy\Models\Branch;
use App\Modules\Billing\Services\PaymentAccountsRepository;
use App\Modules\Settings\Enums\SettingKey;
use Illuminate\Support\Facades\Storage;

final class AppConfigRepository
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly PaymentAccountsRepository $paymentAccounts,
    ) {}

    /** @return array<string, mixed> */
    public function get(): array
    {
        $splashPath = trim($this->settings->string(SettingKey::SplashImagePath));
        $paymentConfig = $this->paymentAccounts->activeForApp();

        return [
            'app_default_locale' => $this->settings->string(SettingKey::AppDefaultLocale),
            'min_app_version' => $this->settings->string(SettingKey::MinAppVersion),
            'maintenance' => [
                'enabled' => $this->settings->bool(SettingKey::MaintenanceEnabled),
                'message_ar' => $this->settings->string(SettingKey::MaintenanceMessageAr),
                'message_en' => $this->settings->string(SettingKey::MaintenanceMessageEn),
            ],
            'splash' => [
                'image_url' => $splashPath !== '' ? Storage::disk('public')->url($splashPath) : null,
                'sentence_ar' => $this->settings->string(SettingKey::SplashSentenceAr),
                'sentence_en' => $this->settings->string(SettingKey::SplashSentenceEn),
            ],
            'about_app' => [
                'ar' => $this->settings->string(SettingKey::AboutAppAr),
                'en' => $this->settings->string(SettingKey::AboutAppEn),
            ],
            'registration_age' => [
                'min' => $this->settings->int(SettingKey::RegistrationMinAge),
                'max' => $this->settings->int(SettingKey::RegistrationMaxAge),
            ],
            'kit_sizes' => $this->settings->intList(SettingKey::KitSizes),
            'payment_accounts' => $paymentConfig['accounts'],
            'accept_cash_at_academy' => $paymentConfig['accept_cash_at_academy'],
            'proof_rules' => $paymentConfig['proof_rules'],
            'branches' => Branch::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'name_ar', 'name_en', 'phone'])
                ->map(static fn (Branch $b): array => [
                    'id' => $b->id,
                    'name_ar' => $b->name_ar,
                    'name_en' => $b->name_en,
                    'phone' => $b->phone,
                ])
                ->all(),
        ];
    }
}
