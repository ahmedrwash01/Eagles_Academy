<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Queries;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\AcademyPages\Services\SectionRegistry;

final class SectionList
{
    public function __construct(
        private readonly SectionRegistry $registry,
    ) {}

    /** @return array<string, list<array{definition: AcademySectionDefinition, section: AcademySection, count: ?int}>> */
    public function grouped(): array
    {
        $rows = AcademySection::query()
            ->with('editor:id,name')
            ->withCount('items')
            ->get()
            ->keyBy('key');

        $groups = ['header' => [], 'sections' => [], 'footer' => []];

        foreach ($this->registry->all() as $def) {
            /** @var AcademySection|null $section */
            $section = $rows->get($def->key());
            if ($section === null) {
                $section = AcademySection::query()->create(['key' => $def->key(), 'is_visible' => true]);
            }

            $count = match ($def->type()) {
                'collection' => (int) ($section->items_count ?? 0),
                'derived' => $def->count(),
                default => null,
            };

            $groups[$def->group()][] = [
                'definition' => $def,
                'section' => $section,
                'count' => $count,
            ];
        }

        return $groups;
    }
}
