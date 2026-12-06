<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Http\Controllers;

use App\Modules\Academy\Queries\TeamsOverview;
use App\Modules\Coaches\Queries\CoachCards;
use App\Modules\Coaches\Queries\PageSummary;
use Illuminate\View\View;

final class CoachesPageController
{
    public function __invoke(PageSummary $summary, CoachCards $cards, TeamsOverview $teams): View
    {
        return view('coaches::index', [
            'summary' => $summary->fetch(),
            'cards' => $cards->fetch(),
            'teams' => $teams->fetch(),
        ]);
    }
}
