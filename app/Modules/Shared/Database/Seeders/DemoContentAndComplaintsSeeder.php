<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Complaints\Enums\ComplaintSource;
use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Enums\ComplaintType;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Complaints\Models\ComplaintCategory;
use App\Modules\Complaints\Services\ComplaintReference;
use App\Modules\Content\Enums\NewsCategory;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Facades\Storage;

final class DemoContentAndComplaintsSeeder
{
    public function __construct(
        private readonly ComplaintReference $references,
    ) {}

    public function seed(Branch $branch, User $owner): void
    {
        $this->seedNews($owner);
        $this->seedComplaints($branch, $owner);
    }

    private function seedNews(User $owner): void
    {
        $coverOne = $this->storeSampleCover('demo-cover-1.png');
        $coverTwo = $this->storeSampleCover('demo-cover-2.png');

        $posts = [
            [
                'title_ar' => 'افتتاح معسكر الإعداد الصيفي لفريق الناشئين',
                'title_en' => 'Summer Preparation Camp Opens for Youth Squads',
                'body_ar' => "يسعدنا الإعلان عن انطلاق معسكر الإعداد الصيفي لجميع الفئات السنية بفرع العبور.\nيشمل المعسكر تدريبات بدنية وفنية مكثفة تحت إشراف الجهاز الفني.",
                'body_en' => "We are excited to announce the summer preparation camp for all age groups at Obour branch.\nIncludes intensive physical and technical sessions.",
                'category' => NewsCategory::Training,
                'image_path' => $coverOne,
                'status' => NewsStatus::Published,
                'published_at' => now()->subDays(3),
                'notify_on_publish' => true,
                'notified_at' => now()->subDays(3),
                'views_count' => 148,
            ],
            [
                'title_ar' => 'جدول المباريات الودية لنهاية الأسبوع',
                'title_en' => null,
                'body_ar' => 'تُقام المباريات الودية لفرق 2012 و2014 يوم الجمعة الساعة 5 مساءً على الملعب الرئيسي.',
                'body_en' => null,
                'category' => NewsCategory::Matches,
                'image_path' => $coverTwo,
                'status' => NewsStatus::Published,
                'published_at' => now()->subDay(),
                'notify_on_publish' => false,
                'notified_at' => null,
                'views_count' => 89,
            ],
            [
                'title_ar' => 'رحلة الأكاديمية الترفيهية إلى الإسكندرية',
                'title_en' => null,
                'body_ar' => 'تفاصيل التسجيل في الرحلة السنوية للاعبين وأولياء الأمور خلال الشهر القادم.',
                'body_en' => null,
                'category' => NewsCategory::Trips,
                'image_path' => null,
                'status' => NewsStatus::Scheduled,
                'published_at' => now()->addDays(2),
                'notify_on_publish' => true,
                'notified_at' => null,
                'views_count' => 0,
            ],
            [
                'title_ar' => 'تحديث لائحة الزي الرسمي للأكاديمية',
                'title_en' => 'Updated Academy Official Kit Guidelines',
                'body_ar' => 'مسودة تعليمات استلام الأطقم الجديدة للموسم الرياضي الحالي.',
                'body_en' => 'Draft guidelines for collecting the new seasonal training kits.',
                'category' => NewsCategory::Academy,
                'image_path' => null,
                'status' => NewsStatus::Draft,
                'published_at' => null,
                'notify_on_publish' => false,
                'notified_at' => null,
                'views_count' => 0,
            ],
        ];

        foreach ($posts as $post) {
            NewsPost::query()->create([...$post, 'author_id' => $owner->id]);
        }
    }

    private function seedComplaints(Branch $branch, User $owner): void
    {
        $categories = ComplaintCategory::query()->ordered()->get();
        if ($categories->isEmpty()) {
            return;
        }

        $guardians = Guardian::query()->orderBy('id')->limit(10)->get();
        $players = Player::query()->where('branch_id', $branch->id)->orderBy('id')->limit(15)->get();

        /** @var list<array{0: ComplaintStatus, 1: ComplaintType, 2: ComplaintSource, 3: string, 4: int}> $entries */
        $entries = [
            [ComplaintStatus::New, ComplaintType::Complaint, ComplaintSource::App, 'تأخر استلام طقم التدريب الجديد', 40],
            [ComplaintStatus::New, ComplaintType::Complaint, ComplaintSource::App, 'تعارض موعد تمرين الثلاثاء مع الحصة الإضافية', 110],
            [ComplaintStatus::New, ComplaintType::Suggestion, ComplaintSource::Dashboard, 'إضافة حصة صباحية يوم السبت لحراس المرمى', 240],
            [ComplaintStatus::InProgress, ComplaintType::Complaint, ComplaintSource::App, 'طلب مراجعة فاتورة الاشتراك الشهري', 600],
            [ComplaintStatus::InProgress, ComplaintType::Complaint, ComplaintSource::App, 'إضاءة الملعب الفرعي رقم 2 تحتاج صيانة', 1200],
            [ComplaintStatus::InProgress, ComplaintType::Suggestion, ComplaintSource::App, 'توفير مياه مبردة إضافية بجانب الملعب', 1800],
            [ComplaintStatus::InProgress, ComplaintType::Complaint, ComplaintSource::Dashboard, 'تحديث رقم هاتف ولي الأمر في التطبيق', 2100],
            [ComplaintStatus::InProgress, ComplaintType::Suggestion, ComplaintSource::App, 'نشر تقييم شهري لمستوى اللاعبين', 2600],
            [ComplaintStatus::Resolved, ComplaintType::Complaint, ComplaintSource::App, 'استفسار عن خصم الأخوة في الاشتراك', 3600],
            [ComplaintStatus::Resolved, ComplaintType::Complaint, ComplaintSource::App, 'تأخر بدء تمرين مواليد 2014 عشر دقائق', 4200],
            [ComplaintStatus::Resolved, ComplaintType::Suggestion, ComplaintSource::Dashboard, 'تخصيص منطقة انتظار مظللة لأولياء الأمور', 5000],
            [ComplaintStatus::Resolved, ComplaintType::Complaint, ComplaintSource::App, 'مقاس الطقم المستلم أصغر من المطلوب', 6400],
            [ComplaintStatus::Resolved, ComplaintType::Complaint, ComplaintSource::App, 'عدم ظهور إشعار موعد المباراة الودية', 7200],
            [ComplaintStatus::Resolved, ComplaintType::Suggestion, ComplaintSource::App, 'إتاحة الدفع الإلكتروني عبر المحافظ الذكية', 8600],
            [ComplaintStatus::Resolved, ComplaintType::Complaint, ComplaintSource::Dashboard, 'طلب نقل اللاعب إلى مجموعة المساء', 9800],
        ];

        foreach ($entries as $idx => [$status, $type, $source, $subject, $minutesAgo]) {
            $createdAt = now()->subMinutes($minutesAgo);
            $guardian = $guardians->isNotEmpty() ? $guardians[$idx % $guardians->count()] : null;
            $player = $players->isNotEmpty() ? $players[$idx % $players->count()] : null;
            $category = $categories[$idx % $categories->count()];

            $complaint = Complaint::query()->create([
                'branch_id' => $branch->id,
                'guardian_id' => $guardian?->id,
                'player_id' => $player?->id,
                'reference' => $this->references->next($createdAt),
                'type' => $type,
                'category_id' => $category->id,
                'subject' => $subject,
                'body' => $subject.' — تفاصيل المتابعة من ولي الأمر.',
                'status' => $status,
                'source' => $source,
                'replied_by' => $status !== ComplaintStatus::New ? $owner->id : null,
                'replied_at' => $status !== ComplaintStatus::New ? $createdAt->copy()->addMinutes(25) : null,
                'created_at' => $createdAt,
            ]);

            if ($status !== ComplaintStatus::New) {
                $complaint->replies()->create([
                    'user_id' => $owner->id,
                    'body' => 'تم استلام رسالتكم وجارٍ التنسيق مع القسم المختص، شكراً لتواصلكم.',
                ]);
            }
        }
    }

    private function storeSampleCover(string $filename): string
    {
        $path = 'news/'.$filename;
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mNk+M9Qz0AEYBxVSF+FAP5FDvcfRYWgAAAAAElFTkSuQmCC');
        Storage::disk('public')->put($path, $png);

        return $path;
    }
}
