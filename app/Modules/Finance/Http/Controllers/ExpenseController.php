<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Finance\Actions\DeleteExpense;
use App\Modules\Finance\Actions\RecordExpense;
use App\Modules\Finance\Actions\UpdateExpense;
use App\Modules\Finance\Enums\PaidFrom;
use App\Modules\Finance\Exceptions\InsufficientCashbox;
use App\Modules\Finance\Http\Requests\StoreExpenseRequest;
use App\Modules\Finance\Http\Requests\UpdateExpenseRequest;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

final class ExpenseController
{
    public function store(StoreExpenseRequest $request, RecordExpense $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $action->execute($request->toExpenseData(), $user->id);
        } catch (InsufficientCashbox|InvalidArgumentException $e) {
            return back()->withErrors(['expense' => $e->getMessage()])->withInput();
        }

        return back()->with('status', __('finance::messages.flash.expense_recorded'));
    }

    public function edit(Expense $expense): View
    {
        $categories = ExpenseCategory::query()
            ->where(static fn ($q) => $q->whereNull('archived_at')->orWhere('id', $expense->expense_category_id))
            ->orderBy('id')
            ->get();

        return view('finance::edit-expense', [
            'expense' => $expense,
            'categories' => $categories,
            'paidFromOptions' => PaidFrom::cases(),
            'paymentAccounts' => PaymentAccount::query()->where('is_active', true)->forBranch($expense->branch_id)->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function update(UpdateExpenseRequest $request, Expense $expense, UpdateExpense $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $action->execute($expense, $request->toExpenseData(), $user->id);
        } catch (InsufficientCashbox|InvalidArgumentException $e) {
            return back()->withErrors(['expense' => $e->getMessage()])->withInput();
        }

        return to_route('finance.index')->with('status', __('finance::messages.flash.expense_updated'));
    }

    public function destroy(Expense $expense, DeleteExpense $action): RedirectResponse
    {
        /** @var User $user */
        $user = request()->user();
        $action->execute($expense, $user->id);

        return back()->with('status', __('finance::messages.flash.expense_deleted'));
    }
}
