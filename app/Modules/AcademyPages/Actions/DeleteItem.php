<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Actions;

use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\Shared\Services\ImageStorage;

final class DeleteItem
{
    public function __construct(
        private readonly ImageStorage $images,
    ) {}

    public function handle(AcademyItem $item, int $userId): void
    {
        $this->images->delete($item->image_path);
        $item->section->update(['updated_by' => $userId]);
        $item->delete();
    }
}
