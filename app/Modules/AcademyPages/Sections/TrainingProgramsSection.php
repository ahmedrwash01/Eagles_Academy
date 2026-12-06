<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Sections;

use App\Modules\AcademyPages\Contracts\AcademySectionDefinition;
use App\Modules\AcademyPages\DTOs\FieldDefinition;
use App\Modules\AcademyPages\DTOs\ItemSchema;

final class TrainingProgramsSection implements AcademySectionDefinition
{
    public function key(): string
    {
        return 'training_programs';
    }

    public function group(): string
    {
        return 'sections';
    }

    public function order(): int
    {
        return 60;
    }

    public function type(): string
    {
        return 'collection';
    }

    public function icon(): string
    {
        return 'dumbbell';
    }

    public function supportsCta(): bool
    {
        return true;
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
            itemLabelKey: 'academy-pages::messages.item_labels.program',
            fields: [
                new FieldDefinition('title', 'text', translatable: true, required: true, rules: ['max:150']),
                new FieldDefinition('age_from', 'number', translatable: false, required: true, rules: ['integer', 'min:3', 'max:40']),
                new FieldDefinition('age_to', 'number', translatable: false, required: true, rules: ['integer', 'min:3', 'max:40', 'gte:data.age_from']),
                new FieldDefinition('sessions', 'text', translatable: true, required: true, rules: ['max:150']),
                new FieldDefinition('focus', 'textarea', translatable: true, required: true, rules: ['max:500']),
                new FieldDefinition('monthly_price', 'money', translatable: false, required: true, rules: ['numeric', 'min:0']),
            ],
        );
    }
}
