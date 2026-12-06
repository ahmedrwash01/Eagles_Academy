<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Controllers;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentAccountType;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Settings\Actions\UpdateAcademySettings;
use App\Modules\Settings\Actions\UpdateAppSettings;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Http\Requests\UpdateAcademySettingsRequest;
use App\Modules\Settings\Http\Requests\UpdateAppSettingsRequest;
use App\Modules\Settings\Services\NotificationRuleBridge;
use App\Modules\Settings\Services\SettingsRepository;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class SettingsController
{
    public function index(
        Request $request,
        SettingsRepository $settings,
        NotificationRuleBridge $notifications,
    ): View {
        /** @var User $actor */
        $actor = $request->user();
        $values = [];
        foreach (SettingKey::cases() as $key) {
            $values[$key->value] = $settings->string($key);
        }

        $editAccountId = $request->integer('edit_account');
        $editingAccount = $editAccountId > 0 ? PaymentAccount::query()->find($editAccountId) : null;

        return view('settings::index', [
            'values' => $values,
            'notifySubscriptionDue' => $notifications->isEnabled('subscription_due'),
            'notifyAbsence' => $notifications->isEnabled('absence'),
            'branches' => Branch::query()->orderBy('sort_order')->orderBy('id')->get(),
            'paymentAccounts' => PaymentAccount::query()->forBranch($actor->is_owner ? null : $actor->branch_id)->orderBy('sort_order')->orderBy('id')->get(),
            'accountTypes' => PaymentAccountType::cases(),
            'editingAccount' => $editingAccount,
            'isOwner' => $actor->is_owner,
        ]);
    }

    public function updateAcademy(UpdateAcademySettingsRequest $request, UpdateAcademySettings $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($request->validated(), $actor->id);
        } catch (DomainException $e) {
            return redirect()->route('settings.index')->withErrors(['academy' => $e->getMessage()]);
        }

        return redirect()->route('settings.index')
            ->with('status', __('settings::messages.flash.academy_saved'));
    }

    public function updateApp(UpdateAppSettingsRequest $request, UpdateAppSettings $action): RedirectResponse
    {
        try {
            $action->handle($request->validated(), $request->file('splash_image'));
        } catch (DomainException $e) {
            return redirect()->route('settings.index')->withErrors(['app' => $e->getMessage()]);
        }

        return redirect()->route('settings.index')
            ->with('status', __('settings::messages.flash.app_saved'));
    }
}
