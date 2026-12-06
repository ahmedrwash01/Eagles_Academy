<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Inventory\Models\StockLevel;
use App\Modules\Players\Models\Player;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Events\SettingsUpdated;
use App\Modules\Settings\Services\SettingsRepository;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class UpdateAppSettings
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    /** @param array<string, mixed> $input */
    public function handle(array $input, ?UploadedFile $splashImage = null): void
    {
        $minAge = (int) ($input[SettingKey::RegistrationMinAge->value] ?? 4);
        $maxAge = (int) ($input[SettingKey::RegistrationMaxAge->value] ?? 17);
        if ($minAge < 1 || $maxAge > 99 || $minAge > $maxAge) {
            throw new DomainException(__('settings::messages.errors.invalid_age_range'));
        }

        $newSizes = $this->parseSizes((string) ($input[SettingKey::KitSizes->value] ?? ''));
        $this->guardRemovedSizes($newSizes);

        $changed = [];

        if ($splashImage !== null) {
            $oldPath = trim($this->settings->string(SettingKey::SplashImagePath));
            $path = $splashImage->store('settings', 'public');
            if (is_string($path)) {
                $this->settings->set(SettingKey::SplashImagePath, $path);
                $changed[] = SettingKey::SplashImagePath->value;
                if ($oldPath !== '' && $oldPath !== $path) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
        }

        $this->settings->set(SettingKey::RegistrationMinAge, $minAge);
        $this->settings->set(SettingKey::RegistrationMaxAge, $maxAge);
        $this->settings->set(SettingKey::KitSizes, implode(',', $newSizes));
        $changed[] = SettingKey::RegistrationMinAge->value;
        $changed[] = SettingKey::RegistrationMaxAge->value;
        $changed[] = SettingKey::KitSizes->value;

        $textKeys = [
            SettingKey::SplashSentenceAr,
            SettingKey::SplashSentenceEn,
            SettingKey::AppDefaultLocale,
            SettingKey::MinAppVersion,
            SettingKey::MaintenanceMessageAr,
            SettingKey::MaintenanceMessageEn,
            SettingKey::AboutAppAr,
            SettingKey::AboutAppEn,
        ];

        foreach ($textKeys as $key) {
            if (array_key_exists($key->value, $input)) {
                $this->settings->set($key, (string) ($input[$key->value] ?? ''));
                $changed[] = $key->value;
            }
        }

        $this->settings->set(SettingKey::MaintenanceEnabled, ! empty($input[SettingKey::MaintenanceEnabled->value]));
        $changed[] = SettingKey::MaintenanceEnabled->value;

        SettingsUpdated::dispatch($changed);
    }

    /** @return list<int> */
    private function parseSizes(string $raw): array
    {
        $parts = array_filter(array_map('trim', explode(',', $raw)), static fn (string $v): bool => $v !== '');
        $sizes = array_values(array_unique(array_map('intval', $parts)));
        sort($sizes);

        if ($sizes === [] || count($sizes) > 12) {
            throw new DomainException(__('settings::messages.errors.invalid_kit_sizes'));
        }

        foreach ($sizes as $size) {
            if ($size < 3 || $size > 20) {
                throw new DomainException(__('settings::messages.errors.invalid_kit_sizes'));
            }
        }

        return $sizes;
    }

    /** @param list<int> $newSizes */
    private function guardRemovedSizes(array $newSizes): void
    {
        $existing = $this->settings->intList(SettingKey::KitSizes);
        $removed = array_diff($existing, $newSizes);

        foreach ($removed as $size) {
            $inStock = StockLevel::query()->where('size', $size)->where('quantity', '>', 0)->exists();
            $onPlayer = Player::query()->where('kit_size', $size)->exists();

            if ($inStock || $onPlayer) {
                throw new DomainException(__('settings::messages.errors.size_in_use', ['size' => $size]));
            }
        }
    }
}
