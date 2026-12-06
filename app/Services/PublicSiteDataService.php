<?php

declare(strict_types=1);

namespace App\Services;

use App\Modules\Academy\Models\Branch;
use App\Modules\Academy\Models\Team;
use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Content\Enums\NewsCategory;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Models\Player;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use App\Modules\Settings\Models\Setting;
use App\Modules\Training\Enums\SessionType;
use App\Modules\Training\Models\Pitch;
use App\Modules\Training\Models\TrainingSession;
use Illuminate\Support\Collection;

final class PublicSiteDataService
{
    public function __construct() {}

    /**
     * Shared layout & site-wide data from DB.
     *
     * @return array<string, mixed>
     */
    public function shared(): array
    {
        $sections = AcademySection::query()
            ->with(['items' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->get()
            ->keyBy('key');

        $branches = Branch::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $primaryBranch = $branches->first();

        $contactSection = $sections->get('contact_numbers');
        $contactItems = $contactSection !== null ? $contactSection->items : collect();

        $phone = $this->findContactValue($contactItems, ['phone', 'mobile', 'هاتف', 'تليفون', 'موبايل'])
            ?? ($primaryBranch !== null ? ($primaryBranch->phone ?? '') : '');

        $whatsapp = $this->findContactValue($contactItems, ['whatsapp', 'واتساب'])
            ?? $phone;

        $email = $this->findContactValue($contactItems, ['email', 'mail', 'بريد', 'ايميل'])
            ?? 'info@eaglesacademy.eg';

        $address = $this->findContactValue($contactItems, ['address', 'location', 'عنوان', 'موقع'])
            ?? ($primaryBranch !== null ? $primaryBranch->name : '');

        $workingHours = $this->findContactValue($contactItems, ['hours', 'schedule', 'مواعيد', 'ساعات'])
            ?? '';

        $settingsMap = Setting::query()
            ->whereIn('key', ['public_app_store_url', 'public_play_store_url'])
            ->pluck('value', 'key');
        $appStoreUrl = (string) ($settingsMap['public_app_store_url'] ?? '#app-showcase');
        $playStoreUrl = (string) ($settingsMap['public_play_store_url'] ?? '#app-showcase');

        return [
            'sections' => $sections,
            'branches' => $branches,
            'primaryBranch' => $primaryBranch,
            'contact' => [
                'phone' => $phone,
                'whatsapp' => $whatsapp,
                'whatsapp_digits' => preg_replace('/\D+/', '', $whatsapp) ?: '',
                'email' => $email,
                'address' => $address,
                'working_hours' => $workingHours,
                'items' => $contactItems,
            ],
            'socials' => $this->sectionItems($sections, 'our_pages'),
            'appLinks' => [
                'app_store' => $appStoreUrl,
                'google_play' => $playStoreUrl,
            ],
            'legalSections' => collect(['regulations', 'terms', 'clothing_policy', 'privacy_policy', 'refund_policy'])
                ->map(fn (string $key) => $sections->get($key))
                ->filter(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function home(): array
    {
        $shared = $this->shared();
        $sections = $shared['sections'];

        $activePlayersCount = Player::withoutGlobalScopes()
            ->where('status', PlayerStatus::Active->value)
            ->count();

        $coaches = Coach::withoutGlobalScopes()
            ->where('is_on_leave', false)
            ->with('branch')
            ->withCount('teams')
            ->orderBy('id')
            ->get();

        $teams = Team::withoutGlobalScopes()
            ->with(['branch', 'coach', 'defaultPitch'])
            ->withCount('players')
            ->orderBy('age_min')
            ->orderBy('id')
            ->get();

        $pitches = Pitch::withoutGlobalScopes()
            ->with('branch')
            ->orderBy('id')
            ->get();

        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('duration_months')
            ->get();

        $privateInMin = PrivatePackage::query()
            ->where('is_active', true)
            ->where('location', PrivateLocation::InPitch->value)
            ->min('price');

        $privateOutMin = PrivatePackage::query()
            ->where('is_active', true)
            ->where('location', PrivateLocation::Outside->value)
            ->min('price');

        $latestNews = NewsPost::query()
            ->where('status', NewsStatus::Published->value)
            ->with('branch')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        $achievements = $this->sectionItems($sections, 'achievements');
        $sponsors = $this->sectionItems($sections, 'sponsors');
        $partners = $this->sectionItems($sections, 'partners');
        $faqItems = $this->sectionItems($sections, 'faq');

        return array_merge($shared, [
            'stats' => [
                'players' => $activePlayersCount,
                'coaches' => $coaches->count(),
                'teams' => $teams->count(),
                'achievements' => $achievements->count(),
                'pitches' => $pitches->count(),
            ],
            'coaches' => $coaches,
            'teams' => $teams,
            'pitches' => $pitches,
            'plans' => $plans,
            'privateInMin' => $privateInMin,
            'privateOutMin' => $privateOutMin,
            'latestNews' => $latestNews,
            'achievements' => $achievements,
            'sponsors' => $sponsors,
            'partners' => $partners,
            'faqItems' => $faqItems,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function about(): array
    {
        $shared = $this->shared();
        $sections = $shared['sections'];

        $activePlayersCount = Player::withoutGlobalScopes()
            ->where('status', PlayerStatus::Active->value)
            ->count();

        $coaches = Coach::withoutGlobalScopes()
            ->where('is_on_leave', false)
            ->with('branch')
            ->withCount('teams')
            ->orderBy('id')
            ->get();

        $pitches = Pitch::withoutGlobalScopes()
            ->with('branch')
            ->orderBy('id')
            ->get();

        $achievementsCount = $this->sectionItems($sections, 'achievements')->count();

        return array_merge($shared, [
            'stats' => [
                'players' => $activePlayersCount,
                'coaches' => $coaches->count(),
                'pitches' => $pitches->count(),
                'achievements' => $achievementsCount,
            ],
            'coaches' => $coaches,
            'pitches' => $pitches,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function programs(): array
    {
        $shared = $this->shared();

        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('duration_months')
            ->get();

        $privateIn = PrivatePackage::query()
            ->where('is_active', true)
            ->where('location', PrivateLocation::InPitch->value)
            ->orderBy('sessions_count')
            ->get()
            ->keyBy('sessions_count');

        $privateOut = PrivatePackage::query()
            ->where('is_active', true)
            ->where('location', PrivateLocation::Outside->value)
            ->orderBy('sessions_count')
            ->get()
            ->keyBy('sessions_count');

        $teams = Team::withoutGlobalScopes()
            ->with(['branch', 'coach', 'defaultPitch'])
            ->orderBy('age_min')
            ->orderBy('id')
            ->get();

        // Build real weekly schedule per team from upcoming or recent non-cancelled sessions.
        $sessions = TrainingSession::withoutGlobalScopes()
            ->whereNull('cancelled_at')
            ->whereIn('type', [SessionType::Team->value, SessionType::Goalkeepers->value])
            ->with(['team', 'pitch', 'coach'])
            ->orderBy('starts_at')
            ->get();

        $scheduleRows = $teams->map(function (Team $team) use ($sessions): array {
            $teamSessions = $sessions->where('team_id', $team->id);
            $daysAr = [];
            $daysEn = [];
            $timeWindow = null;
            $pitchName = $team->defaultPitch?->name;

            foreach ($teamSessions as $session) {
                $dayIndex = (int) $session->starts_at->dayOfWeek;
                $daysAr[$dayIndex] = $this->arabicDayName($dayIndex);
                $daysEn[$dayIndex] = $session->starts_at->format('l');

                if ($timeWindow === null) {
                    $timeWindow = $session->starts_at->format('H:i').' – '.$session->ends_at->format('H:i');
                }
                if ($pitchName === null && $session->pitch !== null) {
                    $pitchName = $session->pitch->name;
                }
            }

            return [
                'team' => $team,
                'days_ar' => implode(' · ', array_values($daysAr)),
                'days_en' => implode(' · ', array_values($daysEn)),
                'time' => $timeWindow,
                'pitch' => $pitchName,
            ];
        });

        $paymentAccounts = PaymentAccount::query()
            ->where('is_active', true)
            ->where('show_in_app', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $billingSettings = Setting::query()
            ->whereIn('key', ['accept_cash_at_academy', 'sibling_discount_enabled'])
            ->pluck('value', 'key');
        $acceptCash = filter_var($billingSettings['accept_cash_at_academy'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $siblingDiscountEnabled = filter_var($billingSettings['sibling_discount_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);

        return array_merge($shared, [
            'plans' => $plans,
            'privateIn' => $privateIn,
            'privateOut' => $privateOut,
            'teams' => $teams,
            'scheduleRows' => $scheduleRows,
            'paymentAccounts' => $paymentAccounts,
            'acceptCash' => $acceptCash,
            'siblingDiscountEnabled' => $siblingDiscountEnabled,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function news(?string $category = null): array
    {
        $shared = $this->shared();
        $sections = $shared['sections'];

        $allPublished = NewsPost::query()
            ->where('status', NewsStatus::Published->value)
            ->with('branch')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        $selectedCategory = NewsCategory::tryFrom((string) $category);

        $filtered = $selectedCategory !== null
            ? $allPublished->where('category', $selectedCategory)->values()
            : $allPublished;

        $featured = $allPublished->first();
        $achievements = $this->sectionItems($sections, 'achievements');

        return array_merge($shared, [
            'featuredNews' => $featured,
            'newsPosts' => $filtered,
            'selectedCategory' => $selectedCategory?->value,
            'categories' => NewsCategory::cases(),
            'achievements' => $achievements,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function register(): array
    {
        $shared = $this->shared();

        $teams = Team::withoutGlobalScopes()
            ->orderBy('age_min')
            ->orderBy('id')
            ->get();

        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('duration_months')
            ->get();

        return array_merge($shared, [
            'teams' => $teams,
            'plans' => $plans,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function policy(string $key): array
    {
        $allowed = ['regulations', 'terms', 'clothing_policy', 'privacy_policy', 'refund_policy'];
        abort_unless(in_array($key, $allowed, true), 404);

        $shared = $this->shared();
        $section = $shared['sections']->get($key);
        abort_if($section === null, 404);

        return array_merge($shared, [
            'policySection' => $section,
        ]);
    }

    /**
     * @param  Collection<string, AcademySection>  $sections
     * @return Collection<int, AcademyItem>
     */
    private function sectionItems(Collection $sections, string $key): Collection
    {
        $section = $sections->get($key);

        return $section !== null ? $section->items : collect();
    }

    /**
     * @param  Collection<int, mixed>  $items
     * @param  list<string>  $needles
     */
    private function findContactValue(Collection $items, array $needles): ?string
    {
        foreach ($items as $item) {
            $haystack = mb_strtolower(implode(' ', array_filter([
                (string) ($item->title_ar ?? ''),
                (string) ($item->title_en ?? ''),
                (string) ($item->data['type'] ?? ''),
            ])));

            foreach ($needles as $needle) {
                if (str_contains($haystack, mb_strtolower($needle))) {
                    $value = (string) ($item->data['value'] ?? $item->subtitle_ar ?? $item->subtitle_en ?? '');
                    if ($value !== '') {
                        return $value;
                    }
                }
            }
        }

        return null;
    }

    private function arabicDayName(int $dayOfWeek): string
    {
        return match ($dayOfWeek) {
            0 => 'الأحد',
            1 => 'الإثنين',
            2 => 'الثلاثاء',
            3 => 'الأربعاء',
            4 => 'الخميس',
            5 => 'الجمعة',
            6 => 'السبت',
            default => '',
        };
    }
}
