<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Queries;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\AcademyPages\Services\SectionRegistry;

final class SectionDetail
{
    public function __construct(
        private readonly SectionRegistry $registry,
    ) {}

    /** @return array{definition: AcademySectionDefinition, section: AcademySection}|null */
    public function find(string $key): ?array
    {
        $definition = $this->registry->find($key);
        if ($definition === null) {
            return null;
        }

        $section = AcademySection::query()
            ->with(['editor:id,name', 'items'])
            ->firstOrCreate(['key' => $key], ['is_visible' => true]);

        return [
            'definition' => $definition,
            'section' => $section,
        ];
    }
}
