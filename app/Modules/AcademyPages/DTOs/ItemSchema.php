<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\DTOs;

final readonly class ItemSchema
{
    /** @param list<FieldDefinition> $fields */
    public function __construct(
        public string $itemLabelKey,
        public array $fields,
        public bool $hasImage = false,
        public bool $imageRequired = false,
    ) {}
}
