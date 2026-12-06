<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Jobs;

use App\Modules\Notifications\Contracts\PushGateway;
use App\Modules\Notifications\DTOs\PushMessage;
use App\Modules\Notifications\Enums\PushStatus;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\AppNotificationRecipient;
use App\Modules\Notifications\Models\DeviceToken;
use App\Modules\Notifications\Services\DeviceTokenService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class SendPushChunkJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /** @param list<int> $recipientIds */
    public function __construct(
        public readonly int $notificationId,
        public readonly array $recipientIds,
    ) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(PushGateway $gateway, DeviceTokenService $tokenService): void
    {
        $notification = AppNotification::withoutBranchScope()->find($this->notificationId);
        if ($notification === null || $this->recipientIds === []) {
            return;
        }

        $recipients = AppNotificationRecipient::query()
            ->where('notification_id', $notification->id)
            ->whereIn('id', $this->recipientIds)
            ->where('push_status', PushStatus::Pending->value)
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $tokensByOwner = $this->loadTokens($recipients->all());

        foreach ($recipients->groupBy('locale') as $locale => $group) {
            $withTokens = [];
            $allTokens = [];

            foreach ($group as $recipient) {
                $ownerTokens = $tokensByOwner[$recipient->recipient_type.':'.$recipient->recipient_id] ?? [];
                if ($ownerTokens === []) {
                    $recipient->update(['push_status' => PushStatus::Skipped, 'delivered_at' => now()]);
                } else {
                    $withTokens[] = [$recipient, $ownerTokens];
                    foreach ($ownerTokens as $t) {
                        $allTokens[] = $t;
                    }
                }
            }

            if ($allTokens === []) {
                continue;
            }

            $message = new PushMessage(
                title: $locale === 'en' && filled($notification->title_en) ? (string) $notification->title_en : $notification->title_ar,
                body: $locale === 'en' && filled($notification->body_en) ? (string) $notification->body_en : $notification->body_ar,
                type: $notification->type->value,
                data: [
                    'notification_id' => $notification->id,
                    'target_type' => $notification->target_type,
                    'target_id' => $notification->target_id ?? '',
                    'target_value' => $notification->target_value ?? '',
                ],
            );

            $result = $gateway->send($message, array_values(array_unique($allTokens)));
            foreach ($result->invalidTokens as $invalid) {
                $tokenService->revoke($invalid);
            }

            $succeededSet = array_flip($result->succeededTokens);
            foreach ($withTokens as [$recipient, $ownerTokens]) {
                $ok = false;
                $err = null;
                foreach ($ownerTokens as $t) {
                    if (isset($succeededSet[$t])) {
                        $ok = true;
                    } elseif (isset($result->failedTokens[$t])) {
                        $err = $result->failedTokens[$t];
                    }
                }
                $recipient->update([
                    'push_status' => $ok ? PushStatus::Sent : PushStatus::Failed,
                    'push_error' => $ok ? null : $err,
                    'delivered_at' => $ok ? now() : null,
                ]);
            }
        }
    }

    /**
     * @param  list<AppNotificationRecipient>  $recipients
     * @return array<string, list<string>>
     */
    private function loadTokens(array $recipients): array
    {
        $byType = [];
        foreach ($recipients as $r) {
            $byType[$r->recipient_type][] = $r->recipient_id;
        }

        $map = [];
        foreach ($byType as $type => $ids) {
            $rows = DeviceToken::query()
                ->where('owner_type', $type)
                ->whereIn('owner_id', array_unique($ids))
                ->whereNull('revoked_at')
                ->get(['owner_id', 'token']);

            foreach ($rows as $row) {
                $map[$type.':'.$row->owner_id][] = $row->token;
            }
        }

        return $map;
    }
}
