<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Actions\UpdateBillingRules;
use App\Modules\Billing\Http\Requests\UpdateBillingRulesRequest;
use Illuminate\Http\RedirectResponse;

final class BillingRulesController
{
    public function update(
        UpdateBillingRulesRequest $request,
        UpdateBillingRules $action,
    ): RedirectResponse {
        $data = $request->validated();
        $data['remind_on_due_day'] = $request->boolean('remind_on_due_day');

        $action->execute($data);

        return back()->with('status', __('billing::messages.flash.rules_updated'));
    }
}
