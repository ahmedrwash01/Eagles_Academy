<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Actions;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\Models\AcademySection;
use DomainException;

final class SetSectionVisibility
{
    public function handle(AcademySection $section, AcademySectionDefinition $definition, bool $visible, int $userId): AcademySection
    {
        if (! $visible && ! $definition->canHide()) {
            throw new DomainException(__('academy-pages::messages.errors.cannot_hide_header'));
        }

        $section->update([
            'is_visible' => $visible,
            'updated_by' => $userId,
        ]);

        return $section;
    }
}
