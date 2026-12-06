<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Enums\PermissionTemplate;
use App\Modules\Access\Models\User;
use App\Modules\Activity\Models\ActivityEntry;
use App\Modules\Coaches\Models\Coach;
use Illuminate\Support\Collection;

final class DemoUsersAndActivitySeeder
{
    /** @param Collection<int, Coach> $coaches */
    public function seed(Branch $branch, User $owner, Collection $coaches): void
    {
        Branch::query()->firstOrCreate(
            ['name_en' => 'New Cairo Branch'],
            [
                'name_ar' => 'فرع التجمع الخامس',
                'phone' => '01099887766',
                'sort_order' => 2,
                'is_active' => true,
            ],
        );

        $mona = $this->upsertStaff('mona.sami', 'منى سامي', 'استقبال وخدمة عملاء', '01012340001', $branch->id, PermissionTemplate::Reception);
        $ahmed = $this->upsertStaff('ahmed.farouk', 'أحمد فاروق', 'محاسب الأكاديمية', '01012340002', $branch->id, PermissionTemplate::Accountant);
        $reem = $this->upsertStaff('reem.hussein', 'ريم حسين', 'مسؤولة المحتوى', '01012340003', $branch->id, PermissionTemplate::ContentManager);

        $coachUser = $this->upsertStaff('coach.karim', 'كابتن كريم', 'مدرب فريق', '01012340004', $branch->id, PermissionTemplate::Coach);
        $firstCoach = $coaches->first();
        if ($firstCoach !== null && $firstCoach->user_id === null) {
            $firstCoach->update(['user_id' => $coachUser->id]);
        }

        $entries = [
            [$mona->id, 'players.activated', ['name' => 'يوسف محمد'], 'players.index', 2],
            [$mona->id, 'private_bookings.confirmed', ['id' => 1], 'private-bookings.index', 5],
            [$ahmed->id, 'pos.shift_closed', ['id' => 1, 'difference' => '0.00'], 'pos.index', 3],
            [$ahmed->id, 'billing.payment_confirmed', ['amount' => '1200.00', 'player' => 'آدم علي'], 'subscriptions.index', 6],
            [$reem->id, 'content.news_published', ['id' => 1, 'category' => 'news'], 'content.index', 4],
            [$owner->id, 'settings.updated', ['count' => 3], 'settings.index', 8],
        ];

        foreach ($entries as [$userId, $action, $params, $route, $hoursAgo]) {
            ActivityEntry::query()->firstOrCreate(
                ['user_id' => $userId, 'action' => $action],
                [
                    'params' => $params,
                    'link_route' => $route,
                    'occurred_at' => now()->subHours($hoursAgo),
                    'created_at' => now()->subHours($hoursAgo),
                ],
            );
        }
    }

    private function upsertStaff(
        string $username,
        string $name,
        string $jobTitle,
        string $phone,
        int $branchId,
        PermissionTemplate $template,
    ): User {
        $user = User::query()->firstOrCreate(
            ['username' => $username],
            [
                'name' => $name,
                'password' => 'password',
                'job_title' => $jobTitle,
                'phone' => $phone,
                'branch_id' => $branchId,
                'is_owner' => false,
                'is_active' => true,
                'must_change_password' => false,
            ],
        );

        if ($user->pageAccesses()->count() === 0) {
            foreach ($template->pages() as $page) {
                $user->pageAccesses()->create(['page' => $page->value]);
            }
        }

        return $user;
    }
}
