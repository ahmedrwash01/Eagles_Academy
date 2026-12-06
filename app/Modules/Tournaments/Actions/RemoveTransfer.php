<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Actions;

use App\Modules\Tournaments\Models\CompetitionTransfer;

final class RemoveTransfer
{
    public function handle(CompetitionTransfer $transfer): void
    {
        $transfer->delete();
    }
}
