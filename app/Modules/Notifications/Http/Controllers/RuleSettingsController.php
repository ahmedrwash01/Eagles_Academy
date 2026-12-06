<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Notifications\Http\Requests\UpdateRuleTemplateRequest;
use App\Modules\Notifications\Models\AutomaticNotificationSetting;
use App\Modules\Notifications\Services\AutomaticNotificationRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class RuleSettingsController
{
    public function update(Request $request, string $key, AutomaticNotificationRegistry $registry): RedirectResponse
    {
        abort_if($registry->find($key) === null, 404);
        /** @var User $user */
        $user = $request->user();

        AutomaticNotificationSetting::query()->updateOrCreate(
            ['key' => $key],
            ['is_enabled' => $request->boolean('is_enabled'), 'updated_by' => $user->id],
        );

        return redirect()->route('notifications.index')
            ->with('status', __('notifications::messages.flash.rule_updated'));
    }

    public function template(UpdateRuleTemplateRequest $request, string $key, AutomaticNotificationRegistry $registry): RedirectResponse
    {
        abort_if($registry->find($key) === null, 404);
        /** @var User $user */
        $user = $request->user();

        AutomaticNotificationSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'title_ar' => $request->string('title_ar')->trim()->toString(),
                'title_en' => $request->filled('title_en') ? $request->string('title_en')->trim()->toString() : null,
                'body_ar' => $request->string('body_ar')->trim()->toString(),
                'body_en' => $request->filled('body_en') ? $request->string('body_en')->trim()->toString() : null,
                'updated_by' => $user->id,
            ],
        );

        return redirect()->route('notifications.index')
            ->with('status', __('notifications::messages.flash.template_saved'));
    }

    public function reset(Request $request, string $key, AutomaticNotificationRegistry $registry): RedirectResponse
    {
        abort_if($registry->find($key) === null, 404);
        /** @var User $user */
        $user = $request->user();

        AutomaticNotificationSetting::query()->updateOrCreate(
            ['key' => $key],
            ['title_ar' => null, 'title_en' => null, 'body_ar' => null, 'body_en' => null, 'updated_by' => $user->id],
        );

        return redirect()->route('notifications.index')
            ->with('status', __('notifications::messages.flash.template_reset'));
    }
}
