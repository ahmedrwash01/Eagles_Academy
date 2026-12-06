<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ComplaintCreated
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly int $complaintId,
        public readonly string $reference,
        public readonly string $type,
        public readonly ?int $guardianId,
    ) {}
}
