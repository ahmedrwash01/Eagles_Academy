<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Actions;

use App\Modules\Academy\Models\Competition;
use DomainException;

final class DeleteCompetition
{
    public function handle(Competition $competition): void
    {
        if ($competition->fixtures()->exists() || $competition->standings()->exists()) {
            throw new DomainException(__('tournaments::messages.errors.cannot_delete_in_use'));
        }

        $competition->teams()->detach();
        $competition->delete();
    }
}
