<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Academy;

use App\Http\Api\V1\Support\ApiActor;
use App\Http\Api\V1\Support\ApiIdempotency;
use App\Modules\Academy\Models\Competition;
use App\Modules\Access\Models\User;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Complaints\Enums\ComplaintSource;
use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Enums\ComplaintType;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Modules\Tournaments\Models\CompetitionStanding;
use App\Modules\Training\Models\Fixture;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class ContentApiController
{
    public function news(Request $request): JsonResponse
    {
        $nowUtc = now('Africa/Cairo')->utc();
        $category = $request->query('category', $request->query('tag'));

        $posts = NewsPost::query()
            ->where('status', NewsStatus::Published)
            ->where(static function ($q) use ($nowUtc): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', $nowUtc);
            })
            ->when(is_string($category) && $category !== '', static fn ($q) => $q->where('category', $category))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (NewsPost $post): array => [
                'id' => (string) $post->id,
                'title' => $post->title,
                'published_at' => $post->published_at !== null
                    ? $post->published_at->copy()->timezone('Africa/Cairo')->toIso8601String()
                    : null,
                'image' => $post->image_path ? Storage::disk('public')->url($post->image_path) : null,
                'body' => $post->body,
                'tag' => $post->category->value,
            ])
            ->all();

        return response()->json(['data' => $posts]);
    }

    public function newsShow(string $id): JsonResponse
    {
        $nowUtc = now('Africa/Cairo')->utc();

        $post = NewsPost::query()
            ->where('status', NewsStatus::Published)
            ->where(static function ($q) use ($nowUtc): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', $nowUtc);
            })
            ->findOrFail((int) $id);

        return response()->json([
            'data' => [
                'id' => (string) $post->id,
                'title' => $post->title,
                'published_at' => $post->published_at !== null
                    ? $post->published_at->copy()->timezone('Africa/Cairo')->toIso8601String()
                    : null,
                'image' => $post->image_path ? Storage::disk('public')->url($post->image_path) : null,
                'body' => $post->body,
                'tag' => $post->category->value,
            ],
        ]);
    }

    public function trips(): JsonResponse
    {
        $today = now('Africa/Cairo')->toDateString();

        $trips = Trip::withoutBranchScope()
            ->withCount([
                'registrations as paid_registrations_count' => static fn ($q) => $q->where('status', RegistrationStatus::Registered),
            ])
            ->where('status', TripStatus::Published)
            ->whereDate('starts_on', '>=', $today)
            ->orderBy('starts_on')
            ->get()
            ->map(static function (Trip $trip): array {
                $programLines = array_values(array_filter(array_map(
                    'trim',
                    preg_split('/\r\n|\r|\n/', (string) $trip->program) ?: [],
                )));

                return [
                    'id' => (string) $trip->id,
                    'title' => $trip->title,
                    'date' => $trip->starts_on->copy()->shiftTimezone('Africa/Cairo')->toIso8601String(),
                    'details' => $trip->description,
                    'includes' => $trip->includes,
                    'price' => (float) $trip->price,
                    'seats_left' => max(0, $trip->seats_total - (int) $trip->getAttribute('paid_registrations_count')),
                    'program' => $programLines,
                ];
            })
            ->all();

        return response()->json(['data' => $trips]);
    }

    public function tournaments(Request $request): JsonResponse
    {
        $actor = $request->user('sanctum');
        $teamIds = $this->resolveTeamIds($request, $actor);

        $competitionsQuery = Competition::query()
            ->with(['teams', 'standings'])
            ->where('is_published', true);

        if ($teamIds !== null) {
            $competitionsQuery->whereHas('teams', static fn ($q) => $q->whereIn('teams.id', $teamIds));
        }

        $competitions = $competitionsQuery->get();

        $competitionItems = $competitions->map(static function (Competition $competition) use ($teamIds): array {
            /** @var CompetitionStanding|null $standing */
            $standing = $teamIds !== null
                ? $competition->standings->whereIn('team_id', $teamIds)->first()
                : $competition->standings->first();

            $standingIndex = $standing !== null
                ? $competition->standings->values()->search(static fn (CompetitionStanding $s): bool => $s->id === $standing->id)
                : false;

            return [
                'id' => (string) $competition->id,
                'kind' => 'league',
                'title' => $competition->name,
                'subtitle' => $competition->season ?? '',
                'rank' => $standingIndex !== false ? (string) (((int) $standingIndex) + 1) : '-',
                'points' => $standing !== null ? $standing->points : 0,
                'played' => $standing !== null ? $standing->played : 0,
            ];
        })->all();

        $resultsQuery = Fixture::withoutBranchScope()
            ->with('competition')
            ->whereNull('cancelled_at')
            ->whereNotNull('result_recorded_at')
            ->orderByDesc('kickoff_at')
            ->limit(10);

        if ($teamIds !== null) {
            $resultsQuery->whereIn('team_id', $teamIds);
        }

        $results = $resultsQuery->get()->map(static fn (Fixture $fixture): array => [
            'opponent' => $fixture->opponent ?? '',
            'date' => $fixture->kickoff_at->copy()->timezone('Africa/Cairo')->toIso8601String(),
            'goals_for' => (int) ($fixture->our_score ?? 0),
            'goals_against' => (int) ($fixture->opponent_score ?? 0),
            'competition' => $fixture->competition !== null ? $fixture->competition->name : '',
        ])->all();

        $nextQuery = Fixture::withoutBranchScope()
            ->with('pitch')
            ->whereNull('cancelled_at')
            ->where('kickoff_at', '>=', now('Africa/Cairo')->utc())
            ->orderBy('kickoff_at');

        if ($teamIds !== null) {
            $nextQuery->whereIn('team_id', $teamIds);
        }

        $next = $nextQuery->first();

        return response()->json([
            'data' => [
                'competitions' => $competitionItems,
                'results' => $results,
                'next_match' => $next === null ? null : [
                    'opponent' => $next->opponent ?? '',
                    'date' => $next->kickoff_at->copy()->timezone('Africa/Cairo')->toIso8601String(),
                    'pitch' => $next->pitch?->name,
                ],
            ],
        ]);
    }

    public function storeComplaint(Request $request): JsonResponse
    {
        if ($cached = ApiIdempotency::recall($request, 'complaints.store')) {
            return $cached;
        }

        $validated = $request->validate([
            'category' => ['required', 'in:coaching,schedule,payments,facilities,other'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $actor = ApiActor::resolve($request);
        $guardianId = null;
        $playerId = null;
        $branchId = 1;

        if ($actor instanceof Guardian) {
            $guardianId = $actor->id;
            $firstPlayer = $actor->players()->first();
            $playerId = $firstPlayer?->id;
            $branchId = $firstPlayer !== null ? $firstPlayer->branch_id : 1;
        } elseif ($actor instanceof Player) {
            $guardianId = $actor->guardian_id;
            $playerId = $actor->id;
            $branchId = $actor->branch_id;
        }

        $ticket = 'NS-'.now('Africa/Cairo')->format('md').'-'.random_int(1000, 9999);
        while (Complaint::withoutBranchScope()->where('reference', $ticket)->exists()) {
            $ticket = 'NS-'.now('Africa/Cairo')->format('md').'-'.random_int(1000, 9999);
        }

        Complaint::query()->create([
            'branch_id' => $branchId,
            'guardian_id' => $guardianId,
            'player_id' => $playerId,
            'reference' => $ticket,
            'type' => ComplaintType::Complaint,
            'subject' => (string) $validated['category'],
            'body' => trim((string) $validated['message']),
            'status' => ComplaintStatus::New,
            'source' => ComplaintSource::App,
        ]);

        $body = [
            'data' => [
                'ticket' => $ticket,
            ],
        ];

        ApiIdempotency::store($request, 'complaints.store', $body, 201);

        return response()->json($body, 201);
    }

    /** @return list<int>|null */
    private function resolveTeamIds(Request $request, mixed $actor): ?array
    {
        if ($request->filled('player_id')) {
            $player = Player::withoutBranchScope()->find((int) $request->input('player_id'));

            return $player?->team_id !== null ? [$player->team_id] : [];
        }

        if ($actor instanceof Guardian) {
            return $actor->players()->whereNotNull('team_id')->pluck('team_id')->map(static fn ($id): int => (int) $id)->all();
        }

        if ($actor instanceof Player) {
            return $actor->team_id !== null ? [$actor->team_id] : [];
        }

        if ($actor instanceof User) {
            $coach = Coach::withoutBranchScope()->with('teams')->where('user_id', $actor->id)->first();
            if ($coach !== null) {
                return $coach->teams->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            }
        }

        return null;
    }
}
