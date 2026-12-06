<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Training\Models\Pitch;
use Illuminate\Support\Collection;

final class DemoOperationsSeeder
{
    /**
     * @param  Collection<int, Coach>  $coaches
     * @param  Collection<int, Team>  $teams
     * @param  Collection<int, Pitch>  $pitches
     */
    public function seed(Branch $branch, User $owner, Collection $coaches, Collection $teams, Collection $pitches): void
    {
        app(DemoFinanceSeeder::class)->seed($branch, $owner);
        app(DemoBillingSeeder::class)->seed($branch, $owner);
        app(DemoPosAndInventorySeeder::class)->seed($branch, $owner);
        app(DemoScheduleAndLineupSeeder::class)->seed($branch, $coaches, $teams, $pitches);
        app(DemoAttendanceSeeder::class)->seed($branch, $owner);
        app(DemoRatingsSeeder::class)->seed($branch, $owner);
        app(DemoPrivateBookingsSeeder::class)->seed($branch, $owner, $coaches, $pitches);
        app(DemoBillingSeeder::class)->seed($branch, $owner);
        app(DemoPosAndInventorySeeder::class)->seed($branch, $owner);
        app(DemoContentAndComplaintsSeeder::class)->seed($branch, $owner);
        app(DemoTournamentsTripsForumSeeder::class)->seed($branch, $owner, $teams);
        app(DemoAcademyAndBannersSeeder::class)->seed($branch, $owner);
        app(DemoNotificationsSeeder::class)->seed($branch, $owner, $teams);
        app(DemoUsersAndActivitySeeder::class)->seed($branch, $owner, $coaches);
    }
}
