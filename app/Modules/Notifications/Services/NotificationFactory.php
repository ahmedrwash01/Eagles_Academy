<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\DTOs\RecipientRef;
use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Enums\PushStatus;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\AppNotificationRecipient;
use App\Modules\Notifications\Models\DeviceToken;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class NotificationFactory
{
    public function __construct(
        private readonly AudienceResolverRegistry $audiences,
    ) {}

    /** @param array<string, mixed> $attributes */
    public function create(
        string $kind,
        NotificationType $type,
        AudienceSpec $audience,
        array $attributes,
        NotificationStatus $status = NotificationStatus::Queued,
        ?Carbon $scheduledAt = null,
    ): AppNotification {
        $resolver = $this->audiences->get($audience->type);
        $recipients = $resolver->resolve($audience);
        $label = $resolver->label($audience);

        $unique = [];
        foreach ($recipients as $ref) {
            $unique[$ref->type.':'.$ref->id] = $ref;
        }
        $distinct = array_values($unique);
        $tokenLocales = $this->tokenLocales($distinct);

        return DB::transaction(function () use ($kind, $type, $audience, $attributes, $status, $scheduledAt, $distinct, $label, $tokenLocales): AppNotification {
            $notification = AppNotification::query()->create([
                'branch_id' => $audience->branchId,
                'kind' => $kind,
                'rule_key' => $attributes['rule_key'] ?? null,
                'type' => $type,
                'title_ar' => $attributes['title_ar'],
                'title_en' => $attributes['title_en'] ?? null,
                'body_ar' => $attributes['body_ar'],
                'body_en' => $attributes['body_en'] ?? null,
                'target_type' => $attributes['target_type'] ?? 'none',
                'target_id' => $attributes['target_id'] ?? null,
                'target_value' => $attributes['target_value'] ?? null,
                'audience_type' => $audience->type,
                'audience_ref' => $audience->ref !== [] ? $audience->ref : null,
                'audience_label' => $label,
                'status' => $status,
                'scheduled_at' => $scheduledAt,
                'recipients_count' => count($distinct),
                'created_by' => $attributes['created_by'] ?? null,
                'dedupe_key' => $attributes['dedupe_key'] ?? null,
                'subject_type' => $attributes['subject_type'] ?? null,
                'subject_id' => $attributes['subject_id'] ?? null,
            ]);

            $now = now();
            $rows = array_map(static fn (RecipientRef $ref): array => [
                'notification_id' => $notification->id,
                'recipient_type' => $ref->type,
                'recipient_id' => $ref->id,
                'locale' => $tokenLocales[$ref->type.':'.$ref->id] ?? ($ref->locale ?: 'ar'),
                'push_status' => PushStatus::Pending->value,
                'created_at' => $now,
                'updated_at' => $now,
            ], $distinct);

            foreach (array_chunk($rows, 500) as $chunk) {
                AppNotificationRecipient::query()->insert($chunk);
            }

            return $notification;
        });
    }

    /**
     * @param  list<RecipientRef>  $recipients
     * @return array<string, string>
     */
    private function tokenLocales(array $recipients): array
    {
        if ($recipients === []) {
            return [];
        }

        $idsByType = [];
        foreach ($recipients as $ref) {
            $idsByType[$ref->type][] = $ref->id;
        }

        $map = [];
        foreach ($idsByType as $type => $ids) {
            $tokens = DeviceToken::query()
                ->where('owner_type', $type)
                ->whereIn('owner_id', $ids)
                ->whereNull('revoked_at')
                ->orderByDesc('last_seen_at')
                ->get(['owner_id', 'locale']);

            foreach ($tokens as $t) {
                $key = $type.':'.$t->owner_id;
                $map[$key] ??= $t->locale;
            }
        }

        return $map;
    }
}
