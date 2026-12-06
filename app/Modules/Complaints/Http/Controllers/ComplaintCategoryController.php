<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Http\Controllers;

use App\Modules\Complaints\Actions\ArchiveComplaintCategory;
use App\Modules\Complaints\Actions\CreateComplaintCategory;
use App\Modules\Complaints\Actions\UpdateComplaintCategory;
use App\Modules\Complaints\Http\Requests\ComplaintCategoryRequest;
use App\Modules\Complaints\Models\ComplaintCategory;
use Illuminate\Http\RedirectResponse;

final class ComplaintCategoryController
{
    public function store(ComplaintCategoryRequest $request, CreateComplaintCategory $action): RedirectResponse
    {
        $action->handle(
            nameAr: $request->string('name_ar')->trim()->toString(),
            nameEn: $request->string('name_en')->trim()->toString(),
            sortOrder: $request->integer('sort_order'),
        );

        return redirect()
            ->route('content.complaints.index', ['categories' => 1])
            ->with('status', __('complaints::messages.flash.category_saved'));
    }

    public function update(
        ComplaintCategoryRequest $request,
        ComplaintCategory $category,
        UpdateComplaintCategory $action,
    ): RedirectResponse {
        $action->handle(
            category: $category,
            nameAr: $request->string('name_ar')->trim()->toString(),
            nameEn: $request->string('name_en')->trim()->toString(),
            sortOrder: $request->filled('sort_order') ? $request->integer('sort_order') : null,
        );

        return redirect()
            ->route('content.complaints.index', ['categories' => 1])
            ->with('status', __('complaints::messages.flash.category_saved'));
    }

    public function archive(ComplaintCategory $category, ArchiveComplaintCategory $action): RedirectResponse
    {
        $action->handle($category);

        return redirect()
            ->route('content.complaints.index', ['categories' => 1])
            ->with('status', __('complaints::messages.flash.category_updated'));
    }
}
