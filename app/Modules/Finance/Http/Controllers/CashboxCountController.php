<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Actions\CountCashbox;
use App\Modules\Finance\Http\Requests\CashboxCountRequest;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

final class CashboxCountController
{
    public function __invoke(CashboxCountRequest $request, CountCashbox $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        try {
            $action->execute((string) $validated['counted_amount'], $validated['note'] ?? null, $user->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['cashbox' => $e->getMessage()]);
        }

        return back()->with('status', __('finance::messages.flash.cashbox_counted'));
    }
}
