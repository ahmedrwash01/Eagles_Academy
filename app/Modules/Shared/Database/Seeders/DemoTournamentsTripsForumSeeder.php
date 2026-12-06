<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Competition;
use App\Modules\Academy\Models\Team;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Forum\Enums\EventStatus;
use App\Modules\Forum\Models\ForumEvent;
use App\Modules\Players\Models\Player;
use App\Modules\Training\Models\Fixture;
use App\Modules\Trips\Enums\RegistrationSource;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripRegistration;
use Illuminate\Support\Collection;

final class DemoTournamentsTripsForumSeeder
{
    /** @param Collection<int, Team> $teams */
    public function seed(Branch $branch, User $owner, Collection $teams): void
    {
        $this->seedTrips($branch, $owner);
        $this->seedForum($branch, $owner);
        $this->seedTournaments($branch, $owner, $teams);
    }

    private function seedTrips(Branch $branch, User $owner): void
    {
        $players = Player::withoutBranchScope()->where('branch_id', $branch->id)->orderBy('id')->limit(25)->get();

        $sokhna = Trip::withoutBranchScope()->create([
            'branch_id' => $branch->id,
            'title_ar' => 'رحلة العين السخنة',
            'title_en' => 'Ain Sokhna Trip',
            'description_ar' => 'رحلة ترفيهية ورياضية شاملة للاعبين وأولياء الأمور.',
            'description_en' => 'Full-day recreational and sports trip for players and families.',
            'program_ar' => "07:30 التجمع والتحرك\n10:00 أنشطة شاطئية وبطولة مصغرة\n14:00 الغداء\n18:00 العودة",
            'program_en' => "07:30 Departure\n10:00 Beach games & mini tournament\n14:00 Lunch\n18:00 Return",
            'includes_ar' => 'الانتقالات، وجبة الغداء، دخول الشاطئ، والمشروبات.',
            'includes_en' => 'Transportation, lunch, beach access, and refreshments.',
            'destination' => 'العين السخنة',
            'meeting_point' => 'بوابة النادي الرئيسية',
            'starts_on' => now()->addDays(5)->toDateString(),
            'ends_on' => now()->addDays(5)->toDateString(),
            'price' => '450.00',
            'seats_total' => 40,
            'registration_opens_at' => now()->subDays(16),
            'payment_due_on' => now()->addDay()->toDateString(),
            'status' => TripStatus::Published,
            'notify_on_publish' => true,
            'registration_notified_at' => now()->subDays(16),
            'created_by' => $owner->id,
        ]);

        foreach ($players->take(21) as $idx => $player) {
            $paid = $idx < 18;
            $payment = $paid ? Payment::withoutBranchScope()->create([
                'branch_id' => $branch->id,
                'player_id' => $player->id,
                'purpose' => PaymentPurpose::Trip,
                'description' => $sokhna->title_ar,
                'amount' => '450.00',
                'method' => $idx % 2 === 0 ? PaymentMethod::Cash : PaymentMethod::Instapay,
                'status' => PaymentStatus::Confirmed,
                'source' => PaymentSource::Pos,
                'paid_at' => now()->subDays($idx % 5),
                'confirmed_by' => $owner->id,
            ]) : null;

            TripRegistration::query()->create([
                'trip_id' => $sokhna->id,
                'player_id' => $player->id,
                'amount' => '450.00',
                'source' => $paid ? RegistrationSource::Pos : RegistrationSource::App,
                'status' => RegistrationStatus::Registered,
                'payment_id' => $payment?->id,
                'registered_at' => now()->subDays(10 - ($idx % 8)),
            ]);
        }

        $museum = Trip::withoutBranchScope()->create([
            'branch_id' => $branch->id,
            'title_ar' => 'رحلة المتحف المصري الكبير',
            'title_en' => 'Grand Egyptian Museum Trip',
            'description_ar' => 'زيارة ثقافية للمتحف المصري الكبير.',
            'description_en' => 'Cultural visit to the Grand Egyptian Museum.',
            'program_ar' => 'جولة إرشادية وورشة تفاعلية للاعبين.',
            'program_en' => 'Guided tour and interactive workshop.',
            'includes_ar' => 'الانتقالات وتذاكر الدخول.',
            'includes_en' => 'Transportation and entry tickets.',
            'destination' => 'الجيزة',
            'starts_on' => now()->addDays(19)->toDateString(),
            'price' => '350.00',
            'seats_total' => 40,
            'registration_opens_at' => now()->subDays(3),
            'payment_due_on' => now()->addDays(15)->toDateString(),
            'status' => TripStatus::Published,
            'created_by' => $owner->id,
        ]);

        foreach ($players->slice(21, 4) as $player) {
            TripRegistration::query()->create([
                'trip_id' => $museum->id,
                'player_id' => $player->id,
                'amount' => '350.00',
                'source' => RegistrationSource::App,
                'status' => RegistrationStatus::Registered,
                'registered_at' => now()->subDay(),
            ]);
        }
    }

    private function seedForum(Branch $branch, User $owner): void
    {
        ForumEvent::withoutBranchScope()->create([
            'branch_id' => $branch->id, 'title_ar' => 'لقاء أولياء الأمور الشهري', 'title_en' => 'Monthly Parents Forum',
            'description_ar' => 'مناقشة خطة التطوير الفني والسلوكي للاعبين.', 'location_ar' => 'القاعة الرئيسية بالأكاديمية',
            'starts_at' => now()->addDays(6)->setTime(18, 0), 'ends_at' => now()->addDays(6)->setTime(20, 0),
            'status' => EventStatus::Published, 'notify_on_publish' => true, 'notified_at' => now()->subDay(), 'created_by' => $owner->id,
        ]);
        ForumEvent::withoutBranchScope()->create([
            'branch_id' => $branch->id, 'title_ar' => 'ندوة التغذية الرياضية للناشئين', 'title_en' => 'Youth Sports Nutrition Seminar',
            'description_ar' => 'نصائح غذائية متكاملة قبل وبعد التمرين.', 'location_ar' => 'قاعة المحاضرات',
            'starts_at' => now()->subDays(10)->setTime(17, 0), 'status' => EventStatus::Published, 'created_by' => $owner->id,
        ]);
        ForumEvent::withoutBranchScope()->create([
            'branch_id' => $branch->id, 'title_ar' => 'اليوم المفتوح لاختبارات المهارات', 'title_en' => null,
            'description_ar' => 'مسودة فعالية تقييم المهارات الفردية.', 'location_ar' => 'الملعب الرئيسي',
            'starts_at' => now()->addDays(20)->setTime(16, 0), 'status' => EventStatus::Draft, 'created_by' => $owner->id,
        ]);
    }

    /** @param Collection<int, Team> $teams */
    private function seedTournaments(Branch $branch, User $owner, Collection $teams): void
    {
        $comps = [
            ['دوري المنطقة', 'Area League', '2026/2027'],
            ['كأس العبور', 'Obour Cup', '2026/2027'],
            ['دوري منطقة القاهرة', 'Cairo Area League', '2026/2027'],
        ];

        $academyTeam = $teams->first();
        $rivals = ['نادي الشمس', 'أكاديمية النصر', 'نادي العبور', 'أكاديمية المستقبل', 'نادي السلام', 'أكاديمية الرواد', 'نادي التحدي'];

        foreach ($comps as $idx => [$ar, $en, $season]) {
            $comp = Competition::query()->firstOrCreate(['name_en' => $en], ['name_ar' => $ar, 'season' => $season, 'status' => 'active', 'is_published' => true]);
            $comp->update(['season' => $season, 'status' => 'active', 'is_published' => true]);
            if ($academyTeam !== null) {
                $comp->teams()->syncWithoutDetaching([$academyTeam->id]);
                $comp->standings()->firstOrCreate(['team_name' => $academyTeam->name_ar], [
                    'team_id' => $academyTeam->id, 'played' => 6, 'won' => 4 + ($idx % 2), 'drawn' => 1, 'lost' => 1 - ($idx % 2),
                    'goals_for' => 14, 'goals_against' => 5, 'points' => (3 * (4 + ($idx % 2))) + 1,
                ]);
            }

            foreach ($rivals as $rIdx => $rival) {
                $w = max(0, 4 - $rIdx);
                $d = 1;
                $l = max(0, 6 - $w - $d);
                $comp->standings()->firstOrCreate(['team_name' => $rival], [
                    'played' => $w + $d + $l, 'won' => $w, 'drawn' => $d, 'lost' => $l,
                    'goals_for' => 10 - $rIdx, 'goals_against' => 4 + $rIdx, 'points' => (3 * $w) + $d,
                ]);
            }

            if ($idx === 0 && $academyTeam !== null) {
                Fixture::withoutBranchScope()->create([
                    'branch_id' => $branch->id, 'team_id' => $academyTeam->id, 'opponent' => 'نادي العبور', 'competition_id' => $comp->id,
                    'kickoff_at' => now()->subDays(4)->setTime(16, 0), 'duration_minutes' => 90, 'our_score' => 3, 'opponent_score' => 1, 'result_recorded_at' => now()->subDays(4),
                ]);
                Fixture::withoutBranchScope()->create([
                    'branch_id' => $branch->id, 'team_id' => $academyTeam->id, 'opponent' => 'أكاديمية النصر', 'competition_id' => $comp->id,
                    'kickoff_at' => now()->addDays(3)->setTime(17, 0), 'duration_minutes' => 90,
                ]);
                $comp->transfers()->create(['player_name' => 'يوسف كريم', 'from_club' => 'أكاديمية النسور', 'to_club' => 'نادي الشمس', 'transferred_on' => now()->subDays(12)->toDateString(), 'created_by' => $owner->id]);
            }
        }
    }
}
