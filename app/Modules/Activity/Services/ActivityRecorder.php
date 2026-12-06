<?php

declare(strict_types=1);

namespace App\Modules\Activity\Services;

use App\Modules\Access\Models\User;
use App\Modules\Activity\Models\ActivityEntry;
use Illuminate\Support\Facades\Auth;

final class ActivityRecorder
{
    public function __construct(
        private readonly ActivityRegistry $registry,
    ) {}

    public function record(object $event): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $now = now();

        foreach ($this->registry->forEvent($event::class) as $rule) {
            $draft = $rule->build($event);
            if ($draft === null) {
                continue;
            }

            ActivityEntry::query()->create([
                'user_id' => $user->id,
                'action' => $draft->action,
                'subject_type' => $draft->subjectType,
                'subject_id' => $draft->subjectId,
                'params' => $draft->params,
                'link_route' => $draft->linkRoute,
                'link_params' => $draft->linkParams,
                'occurred_at' => $now,
                'created_at' => $now,
            ]);
        }
    }
}
