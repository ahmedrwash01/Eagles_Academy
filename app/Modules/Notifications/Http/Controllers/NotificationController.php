<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Academy\Models\Team;
use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Access\Models\User;
use App\Modules\Banners\Enums\AppScreen;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Banners\Services\BannerTargetRegistry;
use App\Modules\Notifications\Actions\SendNotification;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\Enums\NotificationStatus;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Enums\PushStatus;
use App\Modules\Notifications\Http\Requests\SendNotificationRequest;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\AutomaticNotificationSetting;
use App\Modules\Notifications\Queries\NotificationLog;
use App\Modules\Notifications\Services\AutomaticNotificationRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

final class NotificationController
{
    public function index(
        Request $request,
        NotificationLog $log,
        AutomaticNotificationRegistry $rules,
        BannerTargetRegistry $targets,
    ): View {
        $kind = $request->string('kind')->toString() ?: null;
        $status = $request->string('status')->toString() ?: null;
        $search = $request->string('search')->toString() ?: null;

        $settings = AutomaticNotificationSetting::query()->get()->keyBy('key');

        return view('notifications::index', [
            'logs' => $log->paginate($kind, $status, $search),
            'filters' => ['kind' => $kind, 'status' => $status, 'search' => $search],
            'primaryRules' => $rules->byGroup('primary'),
            'operationalRules' => $rules->byGroup('operational'),
            'ruleSettings' => $settings,
            'teams' => Team::query()->orderBy('name_ar')->get(['id', 'name_ar', 'name_en']),
            'types' => NotificationType::cases(),
            'statuses' => NotificationStatus::cases(),
            'targets' => BannerTarget::cases(),
            'screens' => AppScreen::cases(),
            'targetOptions' => $targets->allOptions(),
            'idempotencyToken' => (string) Str::uuid(),
            'largeThreshold' => (int) config('notifications.large_audience_threshold', 100),
        ]);
    }

    public function store(SendNotificationRequest $request, CurrentBranch $branch, SendNotification $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $audienceType = $request->string('audience_type')->toString();
        $ref = match ($audienceType) {
            'team' => ['team_id' => $request->integer('team_id')],
            'players_list' => ['player_ids' => array_map('intval', (array) $request->input('player_ids', []))],
            default => [],
        };

        $targetType = BannerTarget::from($request->string('target_type')->toString());
        $scheduledAt = $request->string('send_mode')->toString() === 'scheduled'
            ? Carbon::parse($request->string('scheduled_at')->toString())
            : null;
        $token = $request->string('idempotency_token')->toString();

        $action->handle(
            type: NotificationType::from($request->string('type')->toString()),
            audience: new AudienceSpec($audienceType, $ref, $branch->id()),
            attributes: [
                'title_ar' => $request->string('title_ar')->trim()->toString(),
                'title_en' => $request->filled('title_en') ? $request->string('title_en')->trim()->toString() : null,
                'body_ar' => $request->string('body_ar')->trim()->toString(),
                'body_en' => $request->filled('body_en') ? $request->string('body_en')->trim()->toString() : null,
                'target_type' => $targetType->value,
                'target_id' => in_array($targetType, [BannerTarget::News, BannerTarget::Trip, BannerTarget::Event, BannerTarget::Complaint, BannerTarget::Player], true) ? $request->integer('target_id') : null,
                'target_value' => in_array($targetType, [BannerTarget::Link, BannerTarget::AcademySection, BannerTarget::AppScreen], true) ? $request->string('target_value')->toString() : null,
                'created_by' => $user->id,
                'dedupe_key' => $token !== '' ? 'manual:'.$user->id.':'.$token : null,
            ],
            scheduledAt: $scheduledAt,
        );

        return redirect()->route('notifications.index')
            ->with('status', __('notifications::messages.flash.sent'));
    }

    public function show(AppNotification $notification): View
    {
        $notification->load('creator:id,name');
        $recipients = $notification->recipients()->orderBy('id')->paginate(25);
        $counts = [
            'recipients' => $notification->recipients_count,
            'delivered' => $notification->recipients()->whereNotNull('delivered_at')->count(),
            'read' => $notification->recipients()->whereNotNull('read_at')->count(),
            'failed' => $notification->recipients()->where('push_status', PushStatus::Failed->value)->count(),
            'skipped' => $notification->recipients()->where('push_status', PushStatus::Skipped->value)->count(),
        ];

        return view('notifications::show', [
            'notification' => $notification,
            'recipients' => $recipients,
            'counts' => $counts,
        ]);
    }
}
