<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\DTOs\FieldDefinition;
use App\Modules\AcademyPages\DTOs\ItemSchema;

final class HeaderSection implements AcademySectionDefinition
{
    public function key(): string
    {
        return 'header';
    }

    public function group(): string
    {
        return 'header';
    }

    public function order(): int
    {
        return 10;
    }

    public function type(): string
    {
        return 'collection';
    }

    public function icon(): string
    {
        return 'sparkles';
    }

    public function supportsCta(): bool
    {
        return false;
    }

    public function canHide(): bool
    {
        return false;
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
            itemLabelKey: 'academy-pages::messages.item_labels.value',
            fields: [
                new FieldDefinition('title', 'text', translatable: true, required: true, rules: ['max:150']),
                new FieldDefinition('subtitle', 'textarea', translatable: true, required: true, rules: ['max:500']),
            ],
        );
    }
}
