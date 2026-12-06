<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Actions\CreateExpenseCategory;
use App\Modules\Finance\Actions\DeleteExpenseCategory;
use App\Modules\Finance\Actions\UpdateExpenseCategory;
use App\Modules\Finance\Http\Requests\ExpenseCategoryRequest;
use App\Modules\Finance\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;

final class ExpenseCategoryController
{
    public function store(ExpenseCategoryRequest $request, CreateExpenseCategory $action): RedirectResponse
    {
        $validated = $request->validated();
        $action->execute((string) $validated['name_ar'], $validated['name_en'] ?? null);

        return back()->with('status', __('finance::messages.flash.category_created'));
    }

    public function update(ExpenseCategoryRequest $request, ExpenseCategory $category, UpdateExpenseCategory $action): RedirectResponse
    {
        $validated = $request->validated();
        $action->execute($category, (string) $validated['name_ar'], $validated['name_en'] ?? null);

        return back()->with('status', __('finance::messages.flash.category_updated'));
    }

    public function destroy(ExpenseCategory $category, DeleteExpenseCategory $action): RedirectResponse
    {
        $deleted = $action->execute($category);

        return back()->with('status', __(
            $deleted ? 'finance::messages.flash.category_deleted' : 'finance::messages.flash.category_archived'
        ));
    }
}
