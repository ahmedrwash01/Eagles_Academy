<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Models\NewsPost;
use App\Modules\Content\Services\NewsImageStorage;

final class DeleteNews
{
    public function __construct(
        private readonly NewsImageStorage $images,
    ) {}

    public function handle(NewsPost $post): void
    {
        $this->images->delete($post->image_path);
        $post->delete();
    }
}
