<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\DTOs\FieldDefinition;
use App\Modules\AcademyPages\DTOs\ItemSchema;

final class FaqSection implements AcademySectionDefinition
{
    public function key(): string
    {
        return 'faq';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 95;
    }

    public function type(): string
    {
        return 'collection';
    }

    public function icon(): string
    {
        return 'help-circle';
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
            itemLabelKey: 'academy-pages::messages.item_labels.faq',
            fields: [
                new FieldDefinition('title', 'text', translatable: true, required: true, rules: ['max:200']),
                new FieldDefinition('subtitle', 'textarea', translatable: true, required: true, rules: ['max:1000']),
            ],
            hasImage: false,
        );
    }
}
