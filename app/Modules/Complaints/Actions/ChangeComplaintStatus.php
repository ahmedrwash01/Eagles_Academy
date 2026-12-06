<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Actions;

use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Models\Complaint;

final class ChangeComplaintStatus
{
    public function handle(Complaint $complaint, ComplaintStatus $status): Complaint
    {
        $complaint->update(['status' => $status]);

        return $complaint;
    }
}
