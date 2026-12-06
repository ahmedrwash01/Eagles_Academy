<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\DTOs\NewsData;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Events\NewsPublished;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Content\Services\NewsImageStorage;
use Illuminate\Support\Facades\DB;

final class SaveNews
{
    public function __construct(
        private readonly NewsImageStorage $images,
    ) {}

    public function handle(?NewsPost $post, NewsData $data, int $authorId, ?int $branchId = null): NewsPost
    {
        $imagePath = $this->resolveImagePath($post, $data);
        $publishedAt = match ($data->status) {
            NewsStatus::Published => $data->publishedAt ?? ($post !== null ? $post->published_at : null) ?? now(),
            NewsStatus::Scheduled => $data->publishedAt,
            NewsStatus::Draft => null,
        };

        $shouldNotify = $data->status === NewsStatus::Published
            && $data->notifyOnPublish
            && $post?->notified_at === null;

        $saved = DB::transaction(function () use ($post, $data, $authorId, $branchId, $imagePath, $publishedAt, $shouldNotify): NewsPost {
            $record = $post ?? new NewsPost(['author_id' => $authorId, 'branch_id' => $branchId]);
            $record->fill([
                'title_ar' => $data->titleAr,
                'title_en' => $data->titleEn,
                'body_ar' => $data->bodyAr,
                'body_en' => $data->bodyEn,
                'category' => $data->category,
                'image_path' => $imagePath,
                'status' => $data->status,
                'published_at' => $publishedAt,
                'notify_on_publish' => $data->notifyOnPublish,
                'notified_at' => $shouldNotify ? now() : $record->notified_at,
            ]);
            $record->save();

            return $record;
        });

        if ($shouldNotify) {
            NewsPublished::dispatch($saved->id, $saved->category->value);
        }

        return $saved;
    }

    private function resolveImagePath(?NewsPost $post, NewsData $data): ?string
    {
        $current = $post?->image_path;

        if ($data->image !== null) {
            return $this->images->store($data->image, $current);
        }

        if ($data->removeImage && $current !== null) {
            $this->images->delete($current);

            return null;
        }

        return $current;
    }
}
