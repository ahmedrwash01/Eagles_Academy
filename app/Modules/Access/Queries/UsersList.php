<?php

declare(strict_types=1);

namespace App\Modules\Access\Queries;

use App\Modules\Access\Models\User;
use App\Modules\Shared\Support\Format;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class UsersList
{
    /**
     * @param  array{search?: string|null, branch_id?: int|string|null, status?: string|null}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function execute(User $actor, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $branchId = $filters['branch_id'] ?? null;
        $status = (string) ($filters['status'] ?? 'all');

        return User::query()
            ->visibleTo($actor)
            ->with(['branch', 'pageAccesses', 'coach'])
            ->when($search !== '', function ($query) use ($search): void {
                $like = Format::like($search);
                $query->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('username', 'like', $like)
                        ->orWhere('job_title', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            })
            ->when($actor->is_owner && $branchId !== null && $branchId !== '', fn ($q) => $q->where('branch_id', (int) $branchId))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'suspended', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('is_owner')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }
}
