<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Academy\Models\Branch;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Models\PosShift;
use App\Modules\Settings\Events\SettingsUpdated;
use App\Modules\Training\Models\Fixture;
use App\Modules\Training\Models\TrainingSession;
use DomainException;

final class ToggleBranch
{
    public function handle(Branch $branch): Branch
    {
        if ($branch->is_active) {
            $hasOtherActive = Branch::query()
                ->where('is_active', true)
                ->where('id', '!=', $branch->id)
                ->exists();

            if (! $hasOtherActive) {
                throw new DomainException(__('settings::messages.errors.last_active_branch'));
            }

            $hasActivePlayers = Player::withoutBranchScope()
                ->where('branch_id', $branch->id)
                ->whereIn('status', [PlayerStatus::Active->value, PlayerStatus::Pending->value])
                ->exists();

            $hasOpenShift = PosShift::withoutBranchScope()
                ->where('branch_id', $branch->id)
                ->whereNull('closed_at')
                ->exists();

            $hasUpcomingSessions = TrainingSession::withoutBranchScope()
                ->where('branch_id', $branch->id)
                ->whereNull('cancelled_at')
                ->where('starts_at', '>=', now())
                ->exists();

            $hasUpcomingFixtures = Fixture::withoutBranchScope()
                ->where('branch_id', $branch->id)
                ->whereNull('cancelled_at')
                ->where('kickoff_at', '>=', now())
                ->exists();

            if ($hasActivePlayers || $hasOpenShift || $hasUpcomingSessions || $hasUpcomingFixtures) {
                throw new DomainException(__('settings::messages.errors.branch_has_active_records'));
            }
        }

        $branch->update(['is_active' => ! $branch->is_active]);
        SettingsUpdated::dispatch(['branches']);

        return $branch;
    }
}
