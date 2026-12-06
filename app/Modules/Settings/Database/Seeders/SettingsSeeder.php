<?php

declare(strict_types=1);

namespace App\Modules\Settings\Database\Seeders;

use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Database\Seeder;

final class SettingsSeeder extends Seeder
{
    public function run(SettingsRepository $settings): void
    {
        foreach (SettingKey::cases() as $key) {
            $settings->set($key, $key->defaultValue());
        }
    }
}
