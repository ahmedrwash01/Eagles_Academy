<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Contracts;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Dashboard\Enums\WidgetSlot;

interface DashboardWidget
{
    public function key(): string;

    public function page(): PageKey;

    public function slot(): WidgetSlot;

    public function order(): int;

    public function view(): string;

    /**
     * @return array<string, mixed>
     */
    public function data(): array;
}
