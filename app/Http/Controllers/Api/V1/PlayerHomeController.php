<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\V1\Support\MobileUserPayload;
use App\Http\Api\V1\Support\PlayerAccess;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Services\SiblingDiscount;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class PlayerHomeController
{
    public function __invoke(
        Request $request,
        string $playerId,
        SiblingDiscount $siblingDiscount,
    ): JsonResponse {
        $player = PlayerAccess::resolveOwnedPlayer($request, $playerId);
        $nowCairo = now('Africa/Cairo');

        $nextSession = null;
        if (in_array($player->status, [PlayerStatus::Active, PlayerStatus::Frozen], true)) {
            $session = TrainingSession::withoutBranchScope()
                ->with(['pitch', 'coach', 'team'])
                ->whereNull('cancelled_at')
                ->where('starts_at', '>', $nowCairo->copy()->utc())
                ->where('starts_at', '<=', $nowCairo->copy()->addDays(8)->utc())
                ->where(static function ($query) use ($player): void {
                    $query->where('player_id', $player->id);
                    if ($player->team_id !== null) {
                        $query->orWhere('team_id', $player->team_id);
                    }
                })
                ->orderBy('starts_at')
                ->first();

            if ($session !== null) {
                $nextSession = [
                    'id' => (string) $session->id,
                    'title' => match ($session->type) {
                        SessionType::Team => $session->team !== null ? $session->team->name : 'Training',
                        SessionType::Goalkeepers => app()->getLocale() === 'en' ? 'Goalkeepers' : 'حراس المرمى',
                        SessionType::Private => app()->getLocale() === 'en' ? 'Private training' : 'تدريب خاص',
                    },
                    'start' => $session->starts_at->copy()->timezone('Africa/Cairo')->toIso8601String(),
                    'duration_minutes' => (int) $session->starts_at->diffInMinutes($session->ends_at),
                    'pitch' => $session->pitch?->name,
                    'coach' => $session->coach?->name,
                    'team' => $session->team?->name,
                    'type' => match ($session->type) {
                        SessionType::Team, SessionType::Goalkeepers => 'training',
                        SessionType::Private => 'private',
                    },
                    'attendance' => 'upcoming',
                ];
            }
        }

        $monthStart = $nowCairo->copy()->startOfMonth()->utc();
        $monthEnd = $nowCairo->copy()->endOfMonth()->utc();

        $monthSessionIds = TrainingSession::withoutBranchScope()
            ->whereNull('cancelled_at')
            ->whereBetween('starts_at', [$monthStart, $monthEnd])
            ->pluck('id');

        $records = $monthSessionIds->isEmpty()
            ? collect()
            : AttendanceRecord::query()
                ->where('player_id', $player->id)
                ->whereHas('sheet', static fn ($q) => $q
                    ->where('attendable_type', 'session')
                    ->whereIn('attendable_id', $monthSessionIds))
                ->get(['status']);

        $attended = $records->where('status', AttendanceStatus::Present)->count();
        $totalMarked = $records->whereIn('status', [
            AttendanceStatus::Present,
            AttendanceStatus::Absent,
            AttendanceStatus::Excused,
        ])->count();

        $latestSub = Subscription::query()
            ->with('plan')
            ->where('player_id', $player->id)
            ->where('status', '!=', SubscriptionStatus::Cancelled)
            ->orderByDesc('period_end')
            ->first();

        $subscriptionPayload = null;
        if ($latestSub !== null) {
            $isPaid = $latestSub->status === SubscriptionStatus::Paid;
            $subscriptionPayload = [
                'plan' => $latestSub->plan !== null ? $latestSub->plan->code : 'monthly',
                'paid' => $isPaid,
                'due_date' => ($isPaid ? $latestSub->period_end->copy()->addDay() : $latestSub->due_on)
                    ->startOfDay()
                    ->shiftTimezone('Africa/Cairo')
                    ->toIso8601String(),
                'amount' => (float) $latestSub->amount,
            ];
        } else {
            $monthly = SubscriptionPlan::query()->where('code', 'monthly')->first();
            if ($monthly !== null) {
                $discounted = $siblingDiscount->forPlayer($player, $monthly->price);
                $subscriptionPayload = [
                    'plan' => 'monthly',
                    'paid' => false,
                    'due_date' => $nowCairo->copy()->startOfDay()->toIso8601String(),
                    'amount' => (float) $discounted['net'],
                ];
            }
        }

        $news = NewsPost::query()
            ->where('status', NewsStatus::Published)
            ->where(static function ($q) use ($nowCairo): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', $nowCairo->copy()->utc());
            })
            ->where(static function ($q) use ($player): void {
                $q->whereNull('branch_id')->orWhere('branch_id', $player->branch_id);
            })
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(2)
            ->get()
            ->map(static fn (NewsPost $post): array => [
                'id' => (string) $post->id,
                'title' => $post->title,
                'published_at' => ($post->published_at ?? $post->created_at)?->copy()->timezone('Africa/Cairo')->toIso8601String(),
                'image' => $post->image_path ? Storage::disk('public')->url($post->image_path) : null,
                'body' => $post->body,
                'tag' => $post->category->value,
            ])
            ->all();

        return response()->json([
            'data' => [
                'player' => MobileUserPayload::playerSummary($player),
                'next_session' => $nextSession,
                'attendance' => [
                    'attended' => $attended,
                    'total' => $totalMarked,
                ],
                'subscription' => $subscriptionPayload,
                'news' => $news,
            ],
        ]);
    }
}
