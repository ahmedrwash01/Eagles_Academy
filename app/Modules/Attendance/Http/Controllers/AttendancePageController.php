<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Http\Controllers;

use App\Modules\Attendance\DTOs\AttendanceEntryRef;
use App\Modules\Attendance\Queries\AttendancePanelData;
use App\Modules\Attendance\Queries\AttendanceSummary;
use App\Modules\Attendance\Queries\WeekAttendance;
use App\Modules\Ratings\Models\RatingCriterion;
use App\Modules\Ratings\Queries\RatingProgress;
use App\Modules\Ratings\Queries\RatingsTable;
use App\Modules\Ratings\Support\RatingPeriod;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AttendancePageController
{
    public function __invoke(
        Request $request,
        AttendanceSummary $summary,
        WeekAttendance $weekAttendance,
        AttendancePanelData $panelData,
        RatingProgress $ratingProgress,
        RatingsTable $ratingsTable,
        SettingsRepository $settings,
    ): View {
        $period = RatingPeriod::parse(is_string($request->query('month')) ? $request->query('month') : null);
        $weekData = $weekAttendance->forWeek(is_string($request->query('week')) ? $request->query('week') : null);

        $selectedRef = AttendanceEntryRef::parse(is_string($request->query('entry')) ? $request->query('entry') : null);
        if ($selectedRef === null && $weekData['rows']->isNotEmpty()) {
            $firstRow = $weekData['rows']->first();
            $selectedRef = new AttendanceEntryRef($firstRow['entry']->source, $firstRow['entry']->id);
        }

        $teamId = $request->filled('team') ? (int) $request->query('team') : null;
        $coachId = $request->filled('coach') ? (int) $request->query('coach') : null;
        $sort = $request->query('sort') === 'average' ? 'average' : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        return view('attendance::index', [
            'period' => $period,
            'prevMonth' => $period->subMonth()->format('Y-m'),
            'nextMonth' => $period->addMonth()->format('Y-m'),
            'attendanceSummary' => $summary->forMonth($period),
            'weekData' => $weekData,
            'panel' => $panelData->forEntry($selectedRef),
            'ratingProgress' => $ratingProgress->forPeriod($period),
            'ratingsData' => $ratingsTable->fetch($period, $teamId, $coachId, $sort, $direction),
            'allCriteria' => RatingCriterion::query()->active()->orderBy('sort_order')->get(),
            'selectedTeamId' => $teamId,
            'selectedCoachId' => $coachId,
            'sort' => $sort,
            'direction' => $direction,
            'ratingSettings' => [
                'deadlineDay' => $settings->int(SettingKey::RatingDeadlineDay),
                'publishImmediately' => $settings->bool(SettingKey::RatingsPublishImmediately),
                'showNote' => $settings->bool(SettingKey::RatingsShowCoachNote),
            ],
        ]);
    }
}
