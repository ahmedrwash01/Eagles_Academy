<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Services;

use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;

final class AcademyContentRepository
{
    public function __construct(
        private readonly SectionRegistry $registry,
    ) {}

    /** @return list<array<string, mixed>> */
    public function visibleSections(): array
    {
        $sections = AcademySection::query()
            ->where('is_visible', true)
            ->with('items')
            ->get()
            ->keyBy('key');

        $out = [];
        foreach ($this->registry->all() as $def) {
            /** @var AcademySection|null $section */
            $section = $sections->get($def->key());
            if ($section === null) {
                continue;
            }

            $out[] = [
                'key' => $def->key(),
                'group' => $def->group(),
                'type' => $def->type(),
                'title' => $section->title,
                'description' => $section->description,
                'body' => $section->body,
                'cta_kind' => $def->supportsCta() ? $section->cta_kind : 'none',
                'cta_value' => $def->supportsCta() ? $section->cta_value : null,
                'count' => $def->type() === 'derived' ? $def->count() : null,
                'items' => $def->type() === 'collection'
                    ? $section->items->map(static fn (AcademyItem $item): array => [
                        'id' => $item->id,
                        'title' => $item->title,
                        'subtitle' => $item->subtitle,
                        'image_url' => $item->imageUrl(),
                        'data' => $item->data ?? [],
                    ])->values()->all()
                    : [],
            ];
        }

        return $out;
    }
}
