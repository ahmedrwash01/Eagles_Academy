<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Models\Setting;

final class SettingsRepository
{
    /** @var array<string, string|null>|null */
    private ?array $loaded = null;

    public function string(SettingKey $key): string
    {
        $this->loaded ??= Setting::query()->pluck('value', 'key')->all();
        $value = $this->loaded[$key->value] ?? null;

        return is_string($value) ? $value : $key->defaultValue();
    }

    public function int(SettingKey $key): int
    {
        return (int) $this->string($key);
    }

    public function bool(SettingKey $key): bool
    {
        return filter_var($this->string($key), FILTER_VALIDATE_BOOLEAN);
    }

    public function time(SettingKey $key): string
    {
        $raw = trim($this->string($key));

        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $raw) === 1
            ? $raw
            : $key->defaultValue();
    }

    /**
     * @return list<int>
     */
    public function intList(SettingKey $key): array
    {
        $parts = array_filter(
            array_map('trim', explode(',', $this->string($key))),
            static fn (string $value): bool => $value !== '' && is_numeric($value),
        );

        return array_values(array_map('intval', $parts));
    }

    public function set(SettingKey $key, string|int|bool $value): void
    {
        $stored = is_bool($value) ? ($value ? '1' : '0') : (string) $value;

        Setting::query()->updateOrCreate(
            ['key' => $key->value],
            ['value' => $stored],
        );

        if ($this->loaded !== null) {
            $this->loaded[$key->value] = $stored;
        }
    }
}
