<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentAccountType;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Http\Requests\SavePaymentAccountRequest;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Shared\Services\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class PaymentAccountsController
{
    public function store(SavePaymentAccountRequest $request, ImageStorage $images): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $branchId = $actor->is_owner ? ($request->filled('branch_id') ? $request->integer('branch_id') : null) : $actor->branch_id;
        $qrPath = $request->hasFile('qr_image') && $request->file('qr_image') !== null
            ? $images->store($request->file('qr_image'), 'payment-accounts')
            : null;
        $sortOrder = ((int) PaymentAccount::query()->max('sort_order')) + 1;

        PaymentAccount::query()->create([
            'branch_id' => $branchId,
            'type' => PaymentAccountType::from($request->string('type')->toString()),
            'provider_label' => $request->string('provider_label')->trim()->toString(),
            'account_name' => $request->string('account_name')->trim()->toString(),
            'account_identifier' => $request->string('account_identifier')->trim()->toString(),
            'instructions_ar' => $request->string('instructions_ar')->trim()->toString() ?: null,
            'instructions_en' => $request->string('instructions_en')->trim()->toString() ?: null,
            'qr_image_path' => $qrPath,
            'is_active' => true,
            'show_in_app' => $request->boolean('show_in_app', true),
            'sort_order' => $sortOrder,
            'created_by' => $actor->id,
        ]);

        return redirect()->route('settings.index')->with('status', __('settings::messages.flash.account_saved'));
    }

    public function update(SavePaymentAccountRequest $request, PaymentAccount $account, ImageStorage $images): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($account->canBeManagedBy($actor), 403);

        $qrPath = $account->qr_image_path;
        if ($request->hasFile('qr_image') && $request->file('qr_image') !== null) {
            $qrPath = $images->store($request->file('qr_image'), 'payment-accounts', $qrPath);
        }

        $account->update([
            'branch_id' => $actor->is_owner ? ($request->filled('branch_id') ? $request->integer('branch_id') : null) : $account->branch_id,
            'type' => PaymentAccountType::from($request->string('type')->toString()),
            'provider_label' => $request->string('provider_label')->trim()->toString(),
            'account_name' => $request->string('account_name')->trim()->toString(),
            'account_identifier' => $request->string('account_identifier')->trim()->toString(),
            'instructions_ar' => $request->string('instructions_ar')->trim()->toString() ?: null,
            'instructions_en' => $request->string('instructions_en')->trim()->toString() ?: null,
            'qr_image_path' => $qrPath,
            'show_in_app' => $request->boolean('show_in_app'),
        ]);

        return redirect()->route('settings.index')->with('status', __('settings::messages.flash.account_saved'));
    }

    public function toggle(Request $request, PaymentAccount $account, SettingsRepository $settings): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($account->canBeManagedBy($actor), 403);

        if ($account->is_active && ! $this->hasOtherMethod($account->id, $settings)) {
            return redirect()->route('settings.index')->withErrors(['payment_account' => __('settings::messages.errors.at_least_one_payment_method')]);
        }

        $account->forceFill(['is_active' => ! $account->is_active])->save();

        return redirect()->route('settings.index')->with('status', __('settings::messages.flash.account_saved'));
    }

    public function move(Request $request, PaymentAccount $account): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($account->canBeManagedBy($actor), 403);
        $dir = $request->string('direction')->toString() === 'up' ? -1 : 1;
        $account->forceFill(['sort_order' => max(0, $account->sort_order + $dir)])->save();

        return redirect()->route('settings.index');
    }

    public function destroy(Request $request, PaymentAccount $account, SettingsRepository $settings): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($account->canBeManagedBy($actor), 403);

        if ($account->is_active && ! $this->hasOtherMethod($account->id, $settings)) {
            return redirect()->route('settings.index')->withErrors(['payment_account' => __('settings::messages.errors.at_least_one_payment_method')]);
        }

        $account->delete();

        return redirect()->route('settings.index')->with('status', __('settings::messages.flash.account_deleted'));
    }

    private function hasOtherMethod(int $excludingId, SettingsRepository $settings): bool
    {
        if ($settings->bool(SettingKey::AcceptCashAtAcademy)) {
            return true;
        }

        return PaymentAccount::query()->where('is_active', true)->where('id', '!=', $excludingId)->exists();
    }
}
