<?php

declare(strict_types=1);

namespace App\Modules\Academy\Services;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use Illuminate\Support\Facades\Auth;

final class CurrentBranch
{
    public function current(): ?Branch
    {
        $sessionBranchId = $this->sessionBranchId();
        if ($sessionBranchId !== null) {
            $branch = Branch::query()->where('is_active', true)->find($sessionBranchId);
            if ($branch instanceof Branch) {
                return $branch;
            }
        }

        $user = Auth::user();
        if ($user instanceof User && $user->branch_id !== null) {
            $branch = Branch::query()->where('is_active', true)->find($user->branch_id);
            if ($branch instanceof Branch) {
                return $branch;
            }
        }

        return Branch::query()->where('is_active', true)->orderBy('id')->first();
    }

    public function id(): ?int
    {
        return $this->current()?->id;
    }

    private function sessionBranchId(): ?int
    {
        if (! app()->bound('session.store')) {
            return null;
        }

        $id = session()->get('branch_id');

        return is_numeric($id) ? (int) $id : null;
    }
}
