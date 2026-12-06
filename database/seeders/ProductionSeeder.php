<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Academy\Database\Seeders\BranchSeeder;
use App\Modules\AcademyPages\Database\Seeders\AcademySectionSeeder;
use App\Modules\Access\Database\Seeders\OwnerSeeder;
use App\Modules\Billing\Database\Seeders\SubscriptionPlanSeeder;
use App\Modules\Complaints\Database\Seeders\ComplaintCategorySeeder;
use App\Modules\Finance\Database\Seeders\ExpenseCategorySeeder;
use App\Modules\Notifications\Database\Seeders\NotificationRuleSeeder;
use App\Modules\PrivateBookings\Database\Seeders\PrivatePackageSeeder;
use App\Modules\Ratings\Database\Seeders\RatingCriteriaSeeder;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use Illuminate\Database\Seeder;

final class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BranchSeeder::class,
            OwnerSeeder::class,
            SubscriptionPlanSeeder::class,
            ExpenseCategorySeeder::class,
            SettingsSeeder::class,
            RatingCriteriaSeeder::class,
            PrivatePackageSeeder::class,
            ComplaintCategorySeeder::class,
            AcademySectionSeeder::class,
            NotificationRuleSeeder::class,
        ]);
    }
}
