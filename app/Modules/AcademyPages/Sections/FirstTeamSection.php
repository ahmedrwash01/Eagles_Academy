<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\DTOs\FieldDefinition;
use App\Modules\AcademyPages\DTOs\ItemSchema;

final class FirstTeamSection implements AcademySectionDefinition
{
    public function key(): string
    {
        return 'first_team';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 40;
    }

    public function type(): string
    {
        return 'collection';
    }

    public function icon(): string
    {
        return 'users';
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
            itemLabelKey: 'academy-pages::messages.item_labels.player',
            fields: [
                new FieldDefinition('title', 'text', translatable: true, required: true, rules: ['max:150']),
                new FieldDefinition('subtitle', 'text', translatable: true, required: true, rules: ['max:100']),
                new FieldDefinition('number', 'number', translatable: false, required: true, rules: ['integer', 'min:1', 'max:99']),
            ],
            hasImage: true,
        );
    }
}
