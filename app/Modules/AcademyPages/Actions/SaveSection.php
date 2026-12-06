<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Actions;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\Models\AcademySection;

final class SaveSection
{
    /** @param array<string, mixed> $attributes */
    public function handle(AcademySection $section, AcademySectionDefinition $definition, array $attributes, int $userId): AcademySection
    {
        $isVisible = $definition->canHide() ? (bool) ($attributes['is_visible'] ?? $section->is_visible) : true;

        $section->update([
            'title_ar' => $attributes['title_ar'] ?? $section->title_ar,
            'title_en' => $attributes['title_en'] ?? null,
            'description_ar' => $attributes['description_ar'] ?? null,
            'description_en' => $attributes['description_en'] ?? null,
            'body_ar' => $attributes['body_ar'] ?? null,
            'body_en' => $attributes['body_en'] ?? null,
            'cta_kind' => $definition->supportsCta() ? (string) ($attributes['cta_kind'] ?? 'none') : 'none',
            'cta_value' => $definition->supportsCta() ? ($attributes['cta_value'] ?? null) : null,
            'is_visible' => $isVisible,
            'updated_by' => $userId,
        ]);

        return $section;
    }
}
