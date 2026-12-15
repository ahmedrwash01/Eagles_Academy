<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\DTOs\FieldDefinition;
use App\Modules\AcademyPages\DTOs\ItemSchema;

final class AchievementsSection implements AcademySectionDefinition
{
    public function key(): string
    {
        return 'achievements';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 30;
    }

    public function type(): string
    {
        return 'collection';
    }

    public function icon(): string
    {
        return 'trophy';
    }

    public function supportsCta(): bool
    {
        return false;
    }

    public function canHide(): bool
    {
        return true;
    }

    public function count(): ?int
    {
        return null;
    }

    public function manageRoute(): ?string
    {
        return null;
    }

    public function itemSchema(): ItemSchema
    {
        $maxYear = (int) date('Y') + 1;

        return new ItemSchema(
            itemLabelKey: 'academy-pages::messages.item_labels.achievement',
            fields: [
                new FieldDefinition('title', 'text', translatable: true, required: true, rules: ['max:150']),
                new FieldDefinition('subtitle', 'text', translatable: true, required: false, rules: ['max:150']),
                new FieldDefinition('year', 'number', translatable: false, required: true, rules: ['integer', 'min:1990', "max:{$maxYear}"]),
                new FieldDefinition('medal', 'select', translatable: false, required: true, options: [
                    'gold' => 'academy-pages::messages.medals.gold',
                    'silver' => 'academy-pages::messages.medals.silver',
                    'bronze' => 'academy-pages::messages.medals.bronze',
                    'none' => 'academy-pages::messages.medals.none',
                ]),
            ],
        );
    }
}
