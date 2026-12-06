<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Contracts;

use App\Modules\AcademyPages\DTOs\ItemSchema;

interface AcademySectionDefinition
{
    public function key(): string;

    public function group(): string;

    public function order(): int;

    public function type(): string;

    public function icon(): string;

    public function supportsCta(): bool;

    public function canHide(): bool;

    public function itemSchema(): ?ItemSchema;

    public function count(): ?int;

    public function manageRoute(): ?string;
}
