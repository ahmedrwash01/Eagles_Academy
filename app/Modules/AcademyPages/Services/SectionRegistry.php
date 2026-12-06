<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Services;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;

final class SectionRegistry
{
    private const GROUP_ORDER = [
        'header' => 1,
        'sections' => 2,
        'footer' => 3,
    ];

    /** @param iterable<AcademySectionDefinition> $definitions */
    public function __construct(
        private readonly iterable $definitions,
    ) {}

    /** @return list<AcademySectionDefinition> */
    public function all(): array
    {
        $items = [];
        foreach ($this->definitions as $def) {
            $items[] = $def;
        }

        usort($items, static function (AcademySectionDefinition $a, AcademySectionDefinition $b): int {
            $ga = self::GROUP_ORDER[$a->group()] ?? 99;
            $gb = self::GROUP_ORDER[$b->group()] ?? 99;

            return $ga !== $gb ? $ga <=> $gb : $a->order() <=> $b->order();
        });

        return $items;
    }

    public function find(string $key): ?AcademySectionDefinition
    {
        foreach ($this->definitions as $def) {
            if ($def->key() === $key) {
                return $def;
            }
        }

        return null;
    }
}
