<?php

declare(strict_types=1);

namespace App\Modules\Lineup\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Lineup\Enums\Formation;
use App\Modules\Lineup\Events\LineupPublished;
use App\Modules\Lineup\Exceptions\StaleLineupVersionException;
use App\Modules\Lineup\Models\FixtureLineupPlayer;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use App\Modules\Training\Enums\LineupStatus;
use App\Modules\Training\Models\Fixture;
use DomainException;
use Illuminate\Support\Facades\DB;

final class SaveLineup
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @param  array<int, int|null>  $slots
     * @param  list<int>  $bench
     */
    public function execute(
        Fixture $fixture,
        Formation|string $formation,
        array $slots,
        array $bench,
        LineupStatus $targetStatus,
        int $expectedVersion,
        int $userId,
    ): Fixture {
        if ($targetStatus === LineupStatus::Published && ! $this->settings->bool(SettingKey::CoachCanPublishLineup)) {
            $actor = User::query()->find($userId);
            if ($actor !== null && $actor->coach()->exists()) {
                throw new DomainException(__('settings::messages.errors.coach_cannot_publish_lineup'));
            }
        }

        $saved = DB::transaction(function () use (
            $fixture,
            $formation,
            $slots,
            $bench,
            $targetStatus,
            $expectedVersion,
            $userId,
        ): Fixture {
            $fresh = Fixture::query()->with('lineupUpdater:id,name')->lockForUpdate()->findOrFail($fixture->id);

            if ($fresh->lineup_version !== $expectedVersion) {
                $updater = $fresh->lineupUpdater->name ?? '—';
                $via = $fresh->lineup_updated_via === 'coach_app'
                    ? __('lineup::messages.via.coach_app')
                    : __('lineup::messages.via.dashboard');

                throw new StaleLineupVersionException($updater, $via);
            }

            FixtureLineupPlayer::query()->where('fixture_id', $fresh->id)->delete();

            foreach ($slots as $slotIndex => $playerId) {
                if ($playerId === null) {
                    continue;
                }

                FixtureLineupPlayer::query()->create([
                    'fixture_id' => $fresh->id,
                    'player_id' => (int) $playerId,
                    'slot_index' => (int) $slotIndex,
                    'bench_order' => null,
                ]);
            }

            foreach ($bench as $order => $playerId) {
                FixtureLineupPlayer::query()->create([
                    'fixture_id' => $fresh->id,
                    'player_id' => (int) $playerId,
                    'slot_index' => null,
                    'bench_order' => $order,
                ]);
            }

            $formationName = $formation instanceof Formation ? $formation->value : $formation;

            $fresh->update([
                'formation' => $formationName,
                'lineup_status' => $targetStatus,
                'lineup_version' => $fresh->lineup_version + 1,
                'lineup_updated_at' => now(),
                'lineup_updated_by' => $userId,
                'lineup_updated_via' => 'dashboard',
            ]);

            return $fresh->refresh();
        });

        if ($targetStatus === LineupStatus::Published) {
            LineupPublished::dispatch($saved->id);
        }

        return $saved;
    }
}
