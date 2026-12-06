<?php

declare(strict_types=1);

namespace App\Modules\Forum\Actions;

use App\Modules\Forum\DTOs\ForumEventData;
use App\Modules\Forum\Enums\EventStatus;
use App\Modules\Forum\Events\ForumEventPublished;
use App\Modules\Forum\Models\ForumEvent;
use App\Modules\Shared\Services\ImageStorage;
use Illuminate\Support\Facades\DB;

final class SaveForumEvent
{
    public function __construct(
        private readonly ImageStorage $images,
    ) {}

    public function handle(?ForumEvent $event, ForumEventData $data, int $branchId, int $userId): ForumEvent
    {
        $coverPath = $this->resolveCoverPath($event, $data);
        $shouldNotify = $data->status === EventStatus::Published
            && $data->notifyOnPublish
            && $event?->notified_at === null;

        $saved = DB::transaction(function () use ($event, $data, $branchId, $userId, $coverPath, $shouldNotify): ForumEvent {
            $record = $event ?? new ForumEvent(['branch_id' => $branchId, 'created_by' => $userId]);
            $record->fill([
                'title_ar' => $data->titleAr,
                'title_en' => $data->titleEn,
                'description_ar' => $data->descriptionAr,
                'description_en' => $data->descriptionEn,
                'location_ar' => $data->locationAr,
                'location_en' => $data->locationEn,
                'starts_at' => $data->startsAt,
                'ends_at' => $data->endsAt,
                'cover_image_path' => $coverPath,
                'status' => $data->status,
                'notify_on_publish' => $data->notifyOnPublish,
                'notified_at' => $shouldNotify ? now() : $record->notified_at,
            ]);
            $record->save();

            return $record;
        });

        if ($shouldNotify) {
            ForumEventPublished::dispatch($saved->id);
        }

        return $saved;
    }

    private function resolveCoverPath(?ForumEvent $event, ForumEventData $data): ?string
    {
        $current = $event?->cover_image_path;

        if ($data->coverImage !== null) {
            return $this->images->store($data->coverImage, 'forum', $current);
        }

        if ($data->removeCover && $current !== null) {
            $this->images->delete($current);

            return null;
        }

        return $current;
    }
}
