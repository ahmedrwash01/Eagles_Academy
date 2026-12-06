<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Actions;

use App\Modules\Coaches\Exceptions\CoachCannotBeRemoved;
use App\Modules\Coaches\Models\Coach;
use Illuminate\Support\Facades\DB;

final class RemoveCoach
{
    public function execute(Coach $coach): void
    {
        if ($coach->teams()->exists()) {
            throw CoachCannotBeRemoved::leadsTeams();
        }

        if ($coach->sessions()->where('ends_at', '>=', now())->exists()) {
            throw CoachCannotBeRemoved::hasFutureSessions();
        }

        DB::transaction(function () use ($coach): void {
            $coach->delete();

            if ($coach->user !== null) {
                $coach->user->update(['is_active' => false]);
            }
        });
    }
}
