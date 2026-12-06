<?php

declare(strict_types=1);

namespace App\Modules\Training\Actions;

use App\Modules\Training\Models\TrainingSession;
use Carbon\CarbonInterface;

final readonly class BulkCancelSessions
{
    public function __construct(
        private CancelSession $cancelSession,
    ) {}

    public function execute(
        CarbonInterface $from,
        CarbonInterface $to,
        int $cancelledByUserId,
        ?int $pitchId = null,
    ): int {
        $sessions = TrainingSession::query()
            ->whereNull('cancelled_at')
            ->whereBetween('starts_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($pitchId !== null, static fn ($q) => $q->where('pitch_id', $pitchId))
            ->get();

        $count = 0;
        foreach ($sessions as $session) {
            $this->cancelSession->execute($session, $cancelledByUserId);
            $count++;
        }

        return $count;
    }
}
