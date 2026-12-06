<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Coach;

use App\Http\Api\V1\Support\CoachAccess;
use App\Http\Api\V1\Support\MobileUserPayload;
use App\Modules\Access\Models\User;
use App\Modules\Lineup\Actions\SaveLineup;
use App\Modules\Lineup\Enums\Formation;
use App\Modules\Lineup\Models\FixtureLineupPlayer;
use App\Modules\Players\Models\Player;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Training\Enums\LineupStatus;
use App\Modules\Training\Models\Fixture;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class CoachLineupController
{
    public function show(Request $request, string $matchId): JsonResponse
    {
        $coach = CoachAccess::resolveCoach($request);
        $fixture = $this->resolveOwnedFixture($coach->teams->pluck('id')->all(), $matchId);

        return response()->json([
            'data' => $this->formatFixtureLineup($fixture),
        ]);
    }

    public function update(
        Request $request,
        string $matchId,
        SaveLineup $saveLineup,
        SettingsRepository $settings,
    ): JsonResponse {
        $coach = CoachAccess::resolveCoach($request);
        $fixture = $this->resolveOwnedFixture($coach->teams->pluck('id')->all(), $matchId);

        $validated = $request->validate([
            'formation' => ['required', Rule::in(array_column(Formation::cases(), 'value'))],
            'starters' => ['required', 'array'],
            'bench' => ['nullable', 'array'],
            'published' => ['required', 'boolean'],
        ]);

        $slots = [];
        foreach (array_values($validated['starters']) as $index => $item) {
            if ($index >= 11) {
                break;
            }
            $id = is_array($item) ? ($item['id'] ?? null) : $item;
            $slots[$index] = $id !== null ? (int) $id : null;
        }

        $bench = [];
        foreach ((array) ($validated['bench'] ?? []) as $item) {
            $id = is_array($item) ? ($item['id'] ?? null) : $item;
            if ($id !== null) {
                $bench[] = (int) $id;
            }
        }

        $wantsPublish = (bool) $validated['published'];
        $targetStatus = ($wantsPublish && $settings->bool(SettingKey::CoachCanPublishLineup))
            ? LineupStatus::Published
            : LineupStatus::Draft;

        try {
            $saved = $saveLineup->execute(
                fixture: $fixture,
                formation: Formation::from((string) $validated['formation']),
                slots: $slots,
                bench: $bench,
                targetStatus: $targetStatus,
                expectedVersion: $fixture->lineup_version,
                userId: (int) $request->user()?->getKey(),
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => $this->formatFixtureLineup($saved),
        ]);
    }

    /** @param list<int> $teamIds */
    private function resolveOwnedFixture(array $teamIds, string $matchId): Fixture
    {
        $id = str_starts_with($matchId, 'm-') ? (int) substr($matchId, 2) : (int) $matchId;

        $fixture = Fixture::withoutBranchScope()
            ->with(['team', 'pitch', 'lineupPlayers.player.team'])
            ->findOrFail($id);

        abort_if(! in_array($fixture->team_id, $teamIds, true), 403, app()->getLocale() === 'en'
            ? 'You are not allowed to manage this match lineup.'
            : 'غير مصرح لك بإدارة تشكيلة هذه المباراة.');

        return $fixture;
    }

    /** @return array<string, mixed> */
    private function formatFixtureLineup(Fixture $fixture): array
    {
        $fixture->loadMissing(['team', 'pitch', 'lineupPlayers.player.team']);

        $updatedByName = $fixture->lineup_updated_by !== null
            ? User::query()->whereKey($fixture->lineup_updated_by)->value('name')
            : null;

        $starters = $fixture->lineupPlayers
            ->whereNotNull('slot_index')
            ->sortBy('slot_index')
            ->values()
            ->map(static fn (FixtureLineupPlayer $lp): array => MobileUserPayload::playerSummary($lp->player))
            ->all();

        $bench = $fixture->lineupPlayers
            ->whereNotNull('bench_order')
            ->sortBy('bench_order')
            ->values()
            ->map(static fn (FixtureLineupPlayer $lp): array => MobileUserPayload::playerSummary($lp->player))
            ->all();

        return [
            'match_id' => (string) $fixture->id,
            'title' => ($fixture->team?->name ?? 'Al-Nosour').' × '.($fixture->opponent ?? ''),
            'subtitle' => $fixture->kickoff_at->copy()->timezone('Africa/Cairo')->locale(app()->getLocale())->translatedFormat('l j M · h:i A').($fixture->pitch ? ' · '.$fixture->pitch->name : ''),
            'formation' => $fixture->formation,
            'starters' => $starters,
            'bench' => $bench,
            'published' => $fixture->lineup_status === LineupStatus::Published,
            'updated_by' => $updatedByName,
        ];
    }
}
