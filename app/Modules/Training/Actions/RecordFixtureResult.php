<?php

declare(strict_types=1);

namespace App\Modules\Training\Actions;

use App\Modules\Training\Events\FixtureResultRecorded;
use App\Modules\Training\Models\Fixture;
use DomainException;

final class RecordFixtureResult
{
    public function handle(Fixture $fixture, ?int $ourScore, ?int $opponentScore): Fixture
    {
        if ($fixture->cancelled_at !== null) {
            throw new DomainException(__('tournaments::messages.errors.fixture_cancelled'));
        }

        if ($fixture->kickoff_at->isFuture()) {
            throw new DomainException(__('tournaments::messages.errors.fixture_future'));
        }

        if (($ourScore === null) !== ($opponentScore === null)) {
            throw new DomainException(__('tournaments::messages.errors.both_scores_required'));
        }

        if ($ourScore !== null && ($ourScore < 0 || $ourScore > 99 || $opponentScore < 0 || $opponentScore > 99)) {
            throw new DomainException(__('tournaments::messages.errors.invalid_score_range'));
        }

        $fixture->update([
            'our_score' => $ourScore,
            'opponent_score' => $opponentScore,
            'result_recorded_at' => $ourScore !== null ? now() : null,
        ]);

        FixtureResultRecorded::dispatch($fixture->id, $fixture->competition_id);

        return $fixture;
    }
}
