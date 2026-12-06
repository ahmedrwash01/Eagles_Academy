<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

interface ContentTab
{
    public function key(): string;

    public function labelKey(): string;

    public function order(): int;

    public function routeName(): string;

    public function badge(): ?int;
}
