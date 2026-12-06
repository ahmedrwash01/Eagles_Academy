<?php

declare(strict_types=1);

namespace App\Modules\Settings\Activity;

use App\Modules\Activity\Contracts\ActivityRule;
use App\Modules\Activity\DTOs\ActivityDraft;
use App\Modules\Settings\Events\SettingsUpdated;

final class SettingsUpdatedActivityRule implements ActivityRule
{
    public function eventClass(): string
    {
        return SettingsUpdated::class;
    }

    public function build(object $event): ?ActivityDraft
    {
        if (! $event instanceof SettingsUpdated) {
            return null;
        }

        return new ActivityDraft(
            action: 'settings.updated',
            subjectType: 'settings',
            subjectId: null,
            params: ['count' => count($event->changedKeys)],
            linkRoute: 'settings.index',
        );
    }
}
