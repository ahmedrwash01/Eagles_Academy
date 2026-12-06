<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Contracts\AutomaticNotification;
use App\Modules\Notifications\Models\AutomaticNotificationSetting;

final class TemplateRenderer
{
    /**
     * @param  list<string>  $allowed
     * @return list<string>
     */
    public function unknownPlaceholders(string $text, array $allowed): array
    {
        preg_match_all('/(?<![a-zA-Z0-9_]):([a-zA-Z][a-zA-Z0-9_]*)/', $text, $matches);
        $found = array_unique($matches[1]);
        $unknown = [];

        foreach ($found as $name) {
            if (! in_array($name, $allowed, true)) {
                $unknown[] = $name;
            }
        }

        return $unknown;
    }

    /**
     * @param  array<string, string|int|float>  $params
     * @return array{title_ar: string, title_en: ?string, body_ar: string, body_en: ?string}
     */
    public function render(
        AutomaticNotification $rule,
        ?AutomaticNotificationSetting $setting,
        object $event,
        array $params,
    ): array {
        $titleKey = $rule->titleKey();
        $bodyKey = $rule->bodyKey($event);

        $rawTitleAr = $setting?->title_ar ?: $this->trans($titleKey, 'ar');
        $rawBodyAr = $setting?->body_ar ?: $this->trans($bodyKey, 'ar');
        $rawTitleEn = $setting?->title_en ?: $this->trans($titleKey, 'en');
        $rawBodyEn = $setting?->body_en ?: $this->trans($bodyKey, 'en');

        $replacements = [];
        foreach ($rule->placeholders() as $name) {
            if (array_key_exists($name, $params)) {
                $replacements[':'.$name] = (string) $params[$name];
            }
        }

        $titleAr = strtr($rawTitleAr, $replacements);
        $bodyAr = strtr($rawBodyAr, $replacements);
        $titleEn = $rawTitleEn !== '' ? strtr($rawTitleEn, $replacements) : $titleAr;
        $bodyEn = $rawBodyEn !== '' ? strtr($rawBodyEn, $replacements) : $bodyAr;

        return [
            'title_ar' => $titleAr,
            'title_en' => $titleEn,
            'body_ar' => $bodyAr,
            'body_en' => $bodyEn,
        ];
    }

    private function trans(string $key, string $locale): string
    {
        $value = __($key, [], $locale);

        return is_string($value) && $value !== $key ? $value : '';
    }
}
