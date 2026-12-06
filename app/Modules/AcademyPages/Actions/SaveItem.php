<?php

declare(strict_types=1);

namespace App\Modules\AcademyPages\Actions;

use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\Shared\Services\ImageStorage;
use Illuminate\Http\UploadedFile;

final class SaveItem
{
    public function __construct(
        private readonly ImageStorage $images,
    ) {}

    /** @param array<string, mixed> $payload */
    public function handle(
        AcademySection $section,
        ?AcademyItem $item,
        array $payload,
        ?UploadedFile $image,
        bool $removeImage,
        int $userId,
    ): AcademyItem {
        $imagePath = $item?->image_path;
        if ($image !== null) {
            $imagePath = $this->images->store($image, 'academy-pages', $imagePath);
        } elseif ($removeImage && $imagePath !== null) {
            $this->images->delete($imagePath);
            $imagePath = null;
        }

        $sortOrder = $item !== null
            ? $item->sort_order
            : ((int) $section->items()->max('sort_order')) + 1;

        $record = $item ?? new AcademyItem(['section_id' => $section->id, 'sort_order' => $sortOrder]);
        $record->fill([
            'title_ar' => $payload['title_ar'] ?? null,
            'title_en' => $payload['title_en'] ?? null,
            'subtitle_ar' => $payload['subtitle_ar'] ?? null,
            'subtitle_en' => $payload['subtitle_en'] ?? null,
            'image_path' => $imagePath,
            'data' => $payload['data'] ?? [],
            'updated_by' => $userId,
        ]);
        $record->save();

        $section->update(['updated_by' => $userId]);

        return $record;
    }
}
