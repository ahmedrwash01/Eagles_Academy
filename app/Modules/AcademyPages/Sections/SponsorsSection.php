<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\DTOs\FieldDefinition;
use App\Modules\AcademyPages\DTOs\ItemSchema;

final class SponsorsSection implements AcademySectionDefinition
{
    public function key(): string
    {
        return 'sponsors';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 90;
    }

    public function type(): string
    {
        return 'collection';
    }

    public function icon(): string
    {
        return 'award';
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
        return new ItemSchema(
            itemLabelKey: 'academy-pages::messages.item_labels.sponsor',
            fields: [
                new FieldDefinition('title', 'text', translatable: true, required: true, rules: ['max:150']),
                new FieldDefinition('website', 'url', translatable: false, required: false, rules: ['url', 'max:255']),
            ],
            hasImage: true,
        );
    }
}
