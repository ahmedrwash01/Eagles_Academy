<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\V1\Support\ApiActor;
use App\Modules\Notifications\Models\AppNotificationRecipient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class NotificationApiController
{
    public function index(Request $request): JsonResponse
    {
        $actor = ApiActor::resolve($request);
        abort_if($actor === null, 401, __('Unauthenticated.'));

        $cutoff = now('Africa/Cairo')->subDays(60)->utc();

        $recipients = AppNotificationRecipient::query()
            ->with('notification')
            ->where('recipient_type', $actor->getMorphClass())
            ->where('recipient_id', $actor->getKey())
            ->where('created_at', '>=', $cutoff)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $data = $recipients->map(static function (AppNotificationRecipient $recipient): array {
            $notification = $recipient->notification;
            /** @var Carbon|null $sentAt */
            $sentAt = $notification->sent_at ?? $recipient->getAttribute('created_at');

            return [
                'id' => (string) $recipient->id,
                'type' => $notification->type->value,
                'title' => $notification->title,
                'body' => $notification->body,
                'created_at' => $sentAt?->copy()->timezone('Africa/Cairo')->toIso8601String(),
                'read' => $recipient->read_at !== null,
                'route' => ($resolved = $notification->resolvedRoute()) !== '' ? $resolved : null,
            ];
        })->values()->all();

        return response()->json(['data' => $data]);
    }

    public function markRead(Request $request): JsonResponse
    {
        $actor = ApiActor::resolve($request);
        abort_if($actor === null, 401, __('Unauthenticated.'));

        $validated = $request->validate([
            'all' => ['sometimes', 'boolean'],
            'ids' => ['required_unless:all,true,1', 'array', 'min:1'],
            'ids.*' => ['required'],
        ]);

        $query = AppNotificationRecipient::query()
            ->where('recipient_type', $actor->getMorphClass())
            ->where('recipient_id', $actor->getKey())
            ->whereNull('read_at');

        if (! $request->boolean('all')) {
            $ids = array_map(static fn ($id): int => (int) $id, $validated['ids']);
            $query->whereIn('id', $ids);
        }

        $query->update(['read_at' => now()]);

        return response()->json([
            'message' => app()->getLocale() === 'en' ? 'Notifications marked as read.' : 'تم تحديد الإشعارات كمقروءة.',
        ]);
    }
}
