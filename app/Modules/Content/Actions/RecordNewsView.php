<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Models\NewsPost;

final class RecordNewsView
{
    public function handle(NewsPost $post): void
    {
        $post->increment('views_count');
    }
}
