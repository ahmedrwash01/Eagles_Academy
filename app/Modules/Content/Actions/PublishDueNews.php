<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Events\NewsPublished;
use App\Modules\Content\Models\NewsPost;
use Illuminate\Support\Facades\DB;

final class PublishDueNews
{
    public function handle(): int
    {
        $duePosts = NewsPost::query()
            ->where('status', NewsStatus::Scheduled->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->get();

        foreach ($duePosts as $post) {
            $shouldNotify = $post->notify_on_publish && $post->notified_at === null;

            DB::transaction(function () use ($post, $shouldNotify): void {
                $post->status = NewsStatus::Published;

                if ($shouldNotify) {
                    $post->notified_at = now();
                }

                $post->save();
            });

            if ($shouldNotify) {
                NewsPublished::dispatch($post->id, $post->category->value);
            }
        }

        return $duePosts->count();
    }
}
