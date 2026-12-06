<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\DTOs;

final readonly class FieldDefinition
{
    /**
     * @param  list<string|object>  $rules
     * @param  array<string, string>  $options
     */
    public function __construct(
        public string $name,
        public string $type,
        public bool $translatable = false,
        public bool $required = true,
        public array $rules = [],
        public array $options = [],
    ) {}
}
