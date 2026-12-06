<?php

declare(strict_types=1);

namespace App\Modules\Shared\Contracts;

use App\Modules\Access\Models\User;

interface NavBadgeProvider
{
    /**
     * Return badge counts keyed by PageKey string value.
     *
     * @return array<string, int>
     */
    public function counts(User $user): array;
}
