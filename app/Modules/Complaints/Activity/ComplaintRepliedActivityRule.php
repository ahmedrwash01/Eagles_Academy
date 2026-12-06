<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Complaints\Events\ComplaintReplied;

final class ComplaintRepliedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return ComplaintReplied::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof ComplaintReplied) {
            return null;
        }

        return new ActivityDraft(
            action: 'complaints.replied',
            subjectType: 'complaint',
            subjectId: $event->complaintId,
            params: ['reference' => $event->reference],
            linkRoute: 'complaints.index',
        );
    }
}
