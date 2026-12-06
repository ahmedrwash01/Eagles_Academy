<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;

final class UnpublishNews
{
    public function handle(NewsPost $post): NewsPost
    {
        $post->update(['status' => NewsStatus::Draft]);

        return $post;
    }
}
