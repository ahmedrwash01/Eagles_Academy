<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Actions;

use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Events\ComplaintReplied;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Complaints\Models\ComplaintReply;
use Illuminate\Support\Facades\DB;

final class ReplyToComplaint
{
    public function handle(Complaint $complaint, int $userId, string $body, ?ComplaintStatus $status = null): ComplaintReply
    {
        $reply = DB::transaction(function () use ($complaint, $userId, $body, $status): ComplaintReply {
            /** @var ComplaintReply $reply */
            $reply = $complaint->replies()->create([
                'user_id' => $userId,
                'body' => $body,
            ]);

            $nextStatus = $status ?? ($complaint->status === ComplaintStatus::New
                ? ComplaintStatus::InProgress
                : $complaint->status);

            $complaint->update([
                'status' => $nextStatus,
                'replied_by' => $userId,
                'replied_at' => now(),
            ]);

            return $reply;
        });

        ComplaintReplied::dispatch(
            $complaint->id,
            $complaint->reference,
            $complaint->guardian_id,
            $reply->id,
        );

        return $reply;
    }
}
