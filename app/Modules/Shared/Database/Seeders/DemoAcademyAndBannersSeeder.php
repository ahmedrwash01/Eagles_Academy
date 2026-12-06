<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\Access\Models\User;
use App\Modules\Banners\Enums\AppScreen;
use App\Modules\Banners\Enums\BannerAudience;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Banners\Models\Banner;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Trips\Models\Trip;
use Illuminate\Support\Facades\Storage;

final class DemoAcademyAndBannersSeeder
{
    public function seed(Branch $branch, User $owner): void
    {
        $this->seedSections($owner);
        $this->seedBanners($branch, $owner);
    }

    private function seedSections(User $owner): void
    {
        $this->updateSec('header', 'أكاديمية النسور لكرة القدم', 'Eagles Football Academy', 'نبني جيل المستقبل بالانضباط والشغف', 'Building tomorrow’s players with discipline and passion', null, null, $owner->id);
        $this->seedItems('header', [
            ['title_ar' => 'الانضباط والاحترام', 'title_en' => 'Discipline & Respect', 'subtitle_ar' => 'الالتزام داخل وخارج الملعب', 'subtitle_en' => 'Commitment on and off the pitch'],
            ['title_ar' => 'العمل الجماعي', 'title_en' => 'Teamwork', 'subtitle_ar' => 'روح الفريق أساس الفوز', 'subtitle_en' => 'Team spirit first'],
            ['title_ar' => 'التطوير المستمر', 'title_en' => 'Continuous Growth', 'subtitle_ar' => 'تقييم شهري لكل لاعب', 'subtitle_en' => 'Monthly player assessments'],
            ['title_ar' => 'الروح الرياضية', 'title_en' => 'Sportsmanship', 'subtitle_ar' => 'اللعب النظيف في كل بطولة', 'subtitle_en' => 'Fair play in every match'],
        ], $owner->id);

        $this->updateSec('about_us', 'عن الأكاديمية', 'About Us', null, null, 'تأسست أكاديمية النسور لتأهيل الناشئين وفق أحدث البرامج التدريبية المعتمدة.', 'Eagles Academy develops youth players with modern coaching methodologies.', $owner->id);
        $this->updateSec('vision_mission', 'الرؤية والرسالة', 'Vision & Mission', null, null, 'أن نكون الأكاديمية الرائدة في إعداد لاعبين محترفين خلقياً وفنياً.', 'To be the leading youth academy developing skilled and disciplined players.', $owner->id);
        $this->updateSec('goalkeeper_school', 'مدرسة حراس المرمى', 'Goalkeeper School', null, null, 'برنامج متخصص لتطوير ردود الفعل والتمركز لحراس المرمى.', 'Specialized program for goalkeeper reflexes and positioning.', $owner->id);
        $this->updateSec('regulations', 'اللوائح', 'Regulations', null, null, 'الالتزام بالزي الرسمي والحضور قبل الموعد بـ 15 دقيقة.', 'Official kit and arrival 15 minutes early are mandatory.', $owner->id);
        $this->updateSec('terms', 'الشروط والأحكام', 'Terms & Conditions', null, null, 'تُجدد الاشتراكات شهرياً وفق سياسة الأكاديمية.', 'Subscriptions renew monthly per academy policy.', $owner->id);
        $this->updateSec('clothing_policy', 'سياسة الملابس الرياضية', 'Sports Clothing Policy', null, null, 'يُشترط ارتداء طقم التدريب الرسمي في جميع الحصص.', 'Official training kit is required in all sessions.', $owner->id);

        $this->seedItems('achievements', [
            ['title_ar' => 'بطل دوري المنطقة تحت 14', 'title_en' => 'Area League U14 Champions', 'data' => ['year' => 2026, 'medal' => 'gold']],
            ['title_ar' => 'وصيف كأس العبور تحت 12', 'title_en' => 'Obour Cup U12 Runner-up', 'data' => ['year' => 2025, 'medal' => 'silver']],
            ['title_ar' => 'المركز الثالث بطولة القاهرة', 'title_en' => 'Cairo Championship 3rd Place', 'data' => ['year' => 2025, 'medal' => 'bronze']],
            ['title_ar' => 'أفضل أكاديمية ناشئين', 'title_en' => 'Best Youth Academy Award', 'data' => ['year' => 2024, 'medal' => 'gold']],
            ['title_ar' => 'بطل دورة الصيف الودية', 'title_en' => 'Summer Friendly Cup Winners', 'data' => ['year' => 2024, 'medal' => 'gold']],
            ['title_ar' => 'جائزة اللعب النظيف', 'title_en' => 'Fair Play Trophy', 'data' => ['year' => 2023, 'medal' => 'bronze']],
        ], $owner->id);

        $firstTeam = [];
        for ($i = 1; $i <= 11; $i++) {
            $firstTeam[] = ['title_ar' => "لاعب الفريق الأول {$i}", 'title_en' => "First Team Player {$i}", 'subtitle_ar' => $i === 1 ? 'حارس مرمى' : 'لاعب وسط', 'subtitle_en' => $i === 1 ? 'Goalkeeper' : 'Midfielder', 'data' => ['number' => $i]];
        }
        $this->seedItems('first_team', $firstTeam, $owner->id);

        $programs = AcademySection::query()->where('key', 'training_programs')->first();
        $programs?->update(['cta_kind' => 'whatsapp', 'cta_value' => '+201001234567', 'updated_by' => $owner->id]);
        $this->seedItems('training_programs', [
            ['title_ar' => 'النجوم الصغار', 'title_en' => 'Little Stars', 'data' => ['age_from' => 4, 'age_to' => 6, 'sessions_ar' => 'حصتان أسبوعياً', 'sessions_en' => '2 sessions/week', 'focus_ar' => 'التوافق الحركي والأساسيات', 'focus_en' => 'Motor skills & basics', 'monthly_price' => '600.00']],
            ['title_ar' => 'الأشبال', 'title_en' => 'Juniors', 'data' => ['age_from' => 7, 'age_to' => 11, 'sessions_ar' => '3 حصص أسبوعياً', 'sessions_en' => '3 sessions/week', 'focus_ar' => 'المهارات الفردية والتمرير', 'focus_en' => 'Technical skills & passing', 'monthly_price' => '850.00']],
            ['title_ar' => 'الناشئين', 'title_en' => 'Youth', 'data' => ['age_from' => 12, 'age_to' => 17, 'sessions_ar' => '4 حصص أسبوعياً', 'sessions_en' => '4 sessions/week', 'focus_ar' => 'التكتيك واللياقة البدنية', 'focus_en' => 'Tactics & conditioning', 'monthly_price' => '1000.00']],
        ], $owner->id);

        $this->seedItems('sponsors', [
            ['title_ar' => 'نايل سبورتس', 'title_en' => 'Nile Sports', 'data' => ['website' => 'https://nilesports.example.com']],
            ['title_ar' => 'مياه صافي', 'title_en' => 'Safi Water', 'data' => ['website' => 'https://safi.example.com']],
        ], $owner->id);
        $this->seedItems('partners', [
            ['title_ar' => 'مستشفى الرياضة التخصصي', 'title_en' => 'Sports Care Clinic', 'data' => ['website' => 'https://sportscare.example.com']],
            ['title_ar' => 'نادي العبور الرياضي', 'title_en' => 'Obour Sporting Club', 'data' => ['website' => 'https://obourclub.example.com']],
        ], $owner->id);
        $this->seedItems('contact_numbers', [
            ['title_ar' => 'الاستقبال', 'title_en' => 'Reception', 'data' => ['kind' => 'phone', 'value' => '01001234567']],
            ['title_ar' => 'واتساب الاشتراكات', 'title_en' => 'Subscriptions WhatsApp', 'data' => ['kind' => 'whatsapp', 'value' => '+201001234567']],
            ['title_ar' => 'البريد الرسمي', 'title_en' => 'Official Email', 'data' => ['kind' => 'email', 'value' => 'info@eaglesacademy.example.com']],
            ['title_ar' => 'العنوان', 'title_en' => 'Address', 'data' => ['kind' => 'address', 'value' => 'مدينة العبور - الحي الخامس']],
            ['title_ar' => 'الموقع على الخريطة', 'title_en' => 'Map Location', 'data' => ['kind' => 'map_link', 'value' => 'https://maps.google.com/?q=Obour+City']],
            ['title_ar' => 'مواعيد العمل', 'title_en' => 'Working Hours', 'data' => ['kind' => 'hours', 'value' => 'يومياً 3 عصراً - 10 مساءً']],
        ], $owner->id);
        $this->seedItems('our_pages', [
            ['title_ar' => 'فيسبوك', 'title_en' => 'Facebook', 'data' => ['platform' => 'facebook', 'url' => 'https://facebook.com/eaglesacademy']],
            ['title_ar' => 'إنستغرام', 'title_en' => 'Instagram', 'data' => ['platform' => 'instagram', 'url' => 'https://instagram.com/eaglesacademy']],
            ['title_ar' => 'يوتيوب', 'title_en' => 'YouTube', 'data' => ['platform' => 'youtube', 'url' => 'https://youtube.com/@eaglesacademy']],
            ['title_ar' => 'تيك توك', 'title_en' => 'TikTok', 'data' => ['platform' => 'tiktok', 'url' => 'https://tiktok.com/@eaglesacademy']],
            ['title_ar' => 'الموقع الرسمي', 'title_en' => 'Website', 'data' => ['platform' => 'website', 'url' => 'https://eaglesacademy.example.com']],
        ], $owner->id);
    }

    private function seedBanners(Branch $branch, User $owner): void
    {
        $img1 = $this->storeSampleBanner('demo-banner-1.png');
        $img2 = $this->storeSampleBanner('demo-banner-2.png');
        $img3 = $this->storeSampleBanner('demo-banner-3.png');
        $img4 = $this->storeSampleBanner('demo-banner-4.png');

        $nilePayment = Payment::withoutBranchScope()->create([
            'branch_id' => $branch->id, 'purpose' => PaymentPurpose::Banner, 'description' => 'Banner ad - Nile Sports',
            'amount' => '2400.00', 'method' => PaymentMethod::BankTransfer, 'status' => PaymentStatus::Confirmed,
            'source' => PaymentSource::Manual, 'paid_at' => now()->subDays(2), 'confirmed_by' => $owner->id,
        ]);

        $trip = Trip::withoutBranchScope()->where('title_en', 'Ain Sokhna Trip')->first();

        Banner::query()->create(['image_path' => $img1, 'title_ar' => 'خصم 20% على أحذية نايل سبورتس', 'title_en' => '20% Off Nile Sports Boots', 'subtitle_ar' => 'حصرياً للاعبي أكاديمية النسور', 'subtitle_en' => 'Exclusive for Eagles Academy players', 'target_type' => BannerTarget::Link, 'target_value' => 'https://nilesports.example.com/offer', 'audience' => BannerAudience::All, 'starts_on' => today()->subDays(3), 'ends_on' => today()->addDays(20), 'advertiser' => 'Nile Sports', 'ad_value' => '2400.00', 'payment_id' => $nilePayment->id, 'is_visible' => true, 'sort_order' => 1, 'views_count' => 312, 'clicks_count' => 48, 'created_by' => $owner->id]);
        Banner::query()->create(['image_path' => $img2, 'title_ar' => 'فتح باب التسجيل لرحلة العين السخنة', 'title_en' => 'Ain Sokhna Trip Registration Open', 'subtitle_ar' => 'احجز مقعدك قبل اكتمال العدد', 'subtitle_en' => 'Book your seat before it fills up', 'target_type' => $trip ? BannerTarget::Trip : BannerTarget::None, 'target_id' => $trip?->id, 'audience' => BannerAudience::ParentsPlayers, 'starts_on' => today()->subDay(), 'ends_on' => today()->addDays(10), 'is_visible' => true, 'sort_order' => 2, 'views_count' => 210, 'clicks_count' => 64, 'created_by' => $owner->id]);
        Banner::query()->create(['image_path' => $img3, 'title_ar' => 'تدريب خاص مع مدرب حراس المرمى', 'title_en' => 'Private Goalkeeper Coaching', 'subtitle_ar' => 'احجز باقتك الفردية الآن', 'subtitle_en' => 'Book your private package now', 'target_type' => BannerTarget::AppScreen, 'target_value' => AppScreen::PrivateTraining->value, 'audience' => BannerAudience::ParentsPlayers, 'starts_on' => today()->subDays(2), 'ends_on' => today()->addDays(15), 'is_visible' => true, 'sort_order' => 3, 'views_count' => 145, 'clicks_count' => 29, 'created_by' => $owner->id]);
        Banner::query()->create(['image_path' => $img4, 'title_ar' => 'حملة مياه صافي للترطيب', 'title_en' => 'Safi Water Hydration Campaign', 'subtitle_ar' => 'قريباً في فروع الأكاديمية', 'subtitle_en' => 'Coming soon to academy branches', 'target_type' => BannerTarget::None, 'audience' => BannerAudience::All, 'starts_on' => today()->addDays(5), 'ends_on' => today()->addDays(30), 'advertiser' => 'Safi Water', 'ad_value' => '1500.00', 'is_visible' => false, 'sort_order' => 4, 'views_count' => 0, 'clicks_count' => 0, 'created_by' => $owner->id]);
    }

    private function updateSec(string $key, string $titleAr, string $titleEn, ?string $descAr, ?string $descEn, ?string $bodyAr, ?string $bodyEn, int $userId): void
    {
        AcademySection::query()->where('key', $key)->update([
            'title_ar' => $titleAr, 'title_en' => $titleEn, 'description_ar' => $descAr, 'description_en' => $descEn,
            'body_ar' => $bodyAr, 'body_en' => $bodyEn, 'updated_by' => $userId,
        ]);
    }

    /** @param list<array<string, mixed>> $items */
    private function seedItems(string $sectionKey, array $items, int $userId): void
    {
        $section = AcademySection::query()->where('key', $sectionKey)->first();
        if ($section === null || $section->items()->exists()) {
            return;
        }
        foreach ($items as $idx => $item) {
            AcademyItem::query()->create([...$item, 'section_id' => $section->id, 'sort_order' => $idx + 1, 'updated_by' => $userId]);
        }
    }

    private function storeSampleBanner(string $filename): string
    {
        $path = 'banners/'.$filename;
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAoAAAAFCAYAAAB8ZH1oAAAAFElEQVR42mNk+M9Qz0AEYBxVSF8AAB5FDvcfRYWgAAAAAElFTkSuQmCC');
        Storage::disk('public')->put($path, $png);

        return $path;
    }
}
