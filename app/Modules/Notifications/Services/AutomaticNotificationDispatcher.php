<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Jobs\DispatchNotificationJob;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\AutomaticNotificationSetting;

final class AutomaticNotificationDispatcher
{
    public function __construct(
        private readonly AutomaticNotificationRegistry $registry,
        private readonly TemplateRenderer $renderer,
        private readonly NotificationFactory $factory,
    ) {}

    public function handle(object $event): void
    {
        foreach ($this->registry->forEvent($event::class) as $rule) {
            $setting = AutomaticNotificationSetting::query()->find($rule->key());
            $enabled = $setting !== null ? $setting->is_enabled : true;

            if (! $enabled && ! $rule->bypassesToggle($event)) {
                continue;
            }

            $draft = $rule->build($event);
            if ($draft === null) {
                continue;
            }

            if ($draft->dedupeKey !== null && AppNotification::withoutBranchScope()->where('dedupe_key', $draft->dedupeKey)->exists()) {
                continue;
            }

            $texts = $this->renderer->render($rule, $setting, $event, $draft->params);
            $notification = $this->factory->create(
                kind: 'automatic',
                type: $rule->type(),
                audience: $draft->audience,
                attributes: [
                    'rule_key' => $rule->key(),
                    'title_ar' => $texts['title_ar'],
                    'title_en' => $texts['title_en'],
                    'body_ar' => $texts['body_ar'],
                    'body_en' => $texts['body_en'],
                    'target_type' => $draft->targetType,
                    'target_id' => $draft->targetId,
                    'target_value' => $draft->targetValue,
                    'dedupe_key' => $draft->dedupeKey,
                    'subject_type' => $draft->subjectType,
                    'subject_id' => $draft->subjectId,
                ],
                status: NotificationStatus::Queued,
            );

            if ($notification->recipients_count > 0) {
                DispatchNotificationJob::dispatch($notification->id);
            } else {
                $notification->update(['status' => NotificationStatus::Sent, 'sent_at' => now()]);
            }
        }
    }
}
