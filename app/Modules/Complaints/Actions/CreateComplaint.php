<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Actions;

use App\Modules\Complaints\Enums\ComplaintSource;
use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Enums\ComplaintType;
use App\Modules\Complaints\Events\ComplaintCreated;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Complaints\Services\ComplaintReference;

final class CreateComplaint
{
    public function __construct(
        private readonly ComplaintReference $references,
    ) {}

    public function handle(
        int $branchId,
        ComplaintType $type,
        int $categoryId,
        string $subject,
        string $body,
        ?int $guardianId = null,
        ?int $playerId = null,
        ComplaintSource $source = ComplaintSource::Dashboard,
    ): Complaint {
        $complaint = Complaint::query()->create([
            'branch_id' => $branchId,
            'guardian_id' => $guardianId,
            'player_id' => $playerId,
            'reference' => $this->references->next(),
            'type' => $type,
            'category_id' => $categoryId,
            'subject' => $subject,
            'body' => $body,
            'status' => ComplaintStatus::New,
            'source' => $source,
        ]);

        ComplaintCreated::dispatch(
            $complaint->id,
            $complaint->reference,
            $complaint->type->value,
            $complaint->guardian_id,
        );

        return $complaint;
    }
}
