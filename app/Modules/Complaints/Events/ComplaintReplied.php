<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ComplaintReplied
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly int $complaintId,
        public readonly string $reference,
        public readonly ?int $guardianId,
        public readonly int $replyId,
    ) {}
}
