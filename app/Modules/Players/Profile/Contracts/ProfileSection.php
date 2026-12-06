<?php

declare(strict_types=1);

namespace App\Modules\Players\Profile\Contracts;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Profile\Enums\ProfileSlot;

interface ProfileSection
{
    public function key(): string;

    public function page(): PageKey;

    public function slot(): ProfileSlot;

    public function order(): int;

    public function view(): string;

    /**
     * @return array<string, mixed>
     */
    public function data(Player $player): array;
}
