<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\DTOs\FieldDefinition;
use App\Modules\AcademyPages\DTOs\ItemSchema;

final class ContactNumbersSection implements AcademySectionDefinition
{
    public function key(): string
    {
        return 'contact_numbers';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 110;
    }

    public function type(): string
    {
        return 'collection';
    }

    public function icon(): string
    {
        return 'phone';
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
            itemLabelKey: 'academy-pages::messages.item_labels.contact',
            fields: [
                new FieldDefinition('kind', 'select', translatable: false, required: true, options: [
                    'phone' => 'academy-pages::messages.contact_kinds.phone',
                    'whatsapp' => 'academy-pages::messages.contact_kinds.whatsapp',
                    'email' => 'academy-pages::messages.contact_kinds.email',
                    'address' => 'academy-pages::messages.contact_kinds.address',
                    'map_link' => 'academy-pages::messages.contact_kinds.map_link',
                    'hours' => 'academy-pages::messages.contact_kinds.hours',
                ]),
                new FieldDefinition('title', 'text', translatable: true, required: true, rules: ['max:150']),
                new FieldDefinition('value', 'text', translatable: false, required: true, rules: ['max:255']),
            ],
        );
    }
}
