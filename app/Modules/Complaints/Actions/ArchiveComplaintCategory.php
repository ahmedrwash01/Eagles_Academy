<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Actions;

use App\Modules\Complaints\Models\ComplaintCategory;

final class ArchiveComplaintCategory
{
    public function handle(ComplaintCategory $category): ComplaintCategory
    {
        $category->update([
            'archived_at' => $category->archived_at === null ? now() : null,
        ]);

        return $category;
    }
}
