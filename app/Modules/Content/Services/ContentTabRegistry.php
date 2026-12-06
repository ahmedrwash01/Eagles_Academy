<?php

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Modules\Content\Contracts\ContentTab;

final class ContentTabRegistry
{
    /** @param iterable<ContentTab> $tabs */
    public function __construct(
        private readonly iterable $tabs,
    ) {}

    /** @return list<ContentTab> */
    public function all(): array
    {
        $items = [];

        foreach ($this->tabs as $tab) {
            $items[] = $tab;
        }

        usort($items, static fn (ContentTab $a, ContentTab $b): int => $a->order() <=> $b->order());

        return $items;
    }

    public function first(): ?ContentTab
    {
        return $this->all()[0] ?? null;
    }
}
