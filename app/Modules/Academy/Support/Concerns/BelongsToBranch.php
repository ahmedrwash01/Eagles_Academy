<?php

declare(strict_types=1);

namespace App\Modules\Academy\Support\Concerns;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Academy\Support\BranchScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToBranch
{
    public static function bootBelongsToBranch(): void
    {
        static::addGlobalScope(new BranchScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('branch_id') === null) {
                $branchId = app(CurrentBranch::class)->id();
                if ($branchId !== null) {
                    $model->setAttribute('branch_id', $branchId);
                }
            }
        });
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithoutBranchScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope(BranchScope::class);
    }
}
