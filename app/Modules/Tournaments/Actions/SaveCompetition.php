<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Actions;

use App\Modules\Academy\Models\Competition;
use Illuminate\Support\Facades\DB;

final class SaveCompetition
{
    /** @param list<int> $teamIds */
    public function handle(
        ?Competition $competition,
        string $nameAr,
        string $nameEn,
        ?string $season,
        string $status,
        bool $isPublished,
        array $teamIds,
    ): Competition {
        return DB::transaction(function () use ($competition, $nameAr, $nameEn, $season, $status, $isPublished, $teamIds): Competition {
            $record = $competition ?? new Competition;
            $record->fill([
                'name_ar' => $nameAr,
                'name_en' => $nameEn,
                'season' => $season,
                'status' => $status,
                'is_published' => $isPublished,
            ]);
            $record->save();
            $record->teams()->sync($teamIds);

            return $record;
        });
    }
}
