<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Queries;

use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Models\Complaint;
use Illuminate\Support\Carbon;

final class NewComplaintsSummary
{
    public function count(): int
    {
        return Complaint::query()
            ->where('status', ComplaintStatus::New)
            ->count();
    }

    public function latestCreatedAt(): ?Carbon
    {
        $latest = Complaint::query()
            ->where('status', ComplaintStatus::New)
            ->latest('created_at')
            ->first(['created_at']);

        return $latest?->created_at;
    }
}
