<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\PublicSiteRegistrationRequest;
use App\Modules\Academy\Models\Branch;
use App\Modules\Players\Enums\PlayerStatus;
use App\Modules\Players\Enums\RegistrationSource;
use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Models\Player;
use App\Services\PublicSiteDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class PublicSiteController
{
    public function __construct(
        private readonly PublicSiteDataService $data,
    ) {}

    public function home(): View
    {
        return view('public.home', $this->data->home());
    }

    public function about(): View
    {
        return view('public.about', $this->data->about());
    }

    public function programs(): View
    {
        return view('public.programs', $this->data->programs());
    }

    public function news(Request $request): View
    {
        $category = $request->query('category');

        return view('public.news', $this->data->news(is_string($category) ? $category : null));
    }

    public function register(): View
    {
        return view('public.register', $this->data->register());
    }

    public function policy(string $key): View
    {
        return view('public.policy', $this->data->policy($key));
    }

    public function storeRegistration(PublicSiteRegistrationRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $branchId = Branch::query()->where('is_active', true)->orderBy('sort_order')->value('id')
            ?? Branch::query()->orderBy('id')->value('id');

        $birthDate = ! empty($validated['birth_date'])
            ? Carbon::parse($validated['birth_date'])->toDateString()
            : now()->subYears((int) ($validated['age'] ?? 10))->startOfYear()->toDateString();

        $phone = trim((string) $validated['guardian_phone']);

        DB::transaction(function () use ($validated, $branchId, $birthDate, $phone): void {
            $guardian = Guardian::query()->where('phone', $phone)->first();

            if ($guardian === null) {
                $guardian = Guardian::query()->create([
                    'name' => trim((string) $validated['guardian_name']),
                    'phone' => $phone,
                    'password' => Str::random(16),
                    'must_change_password' => true,
                ]);
            }

            Player::query()->create([
                'branch_id' => $branchId,
                'guardian_id' => $guardian->id,
                'name' => trim((string) $validated['player_name']),
                'birth_date' => $birthDate,
                'status' => PlayerStatus::Pending,
                'registered_via' => RegistrationSource::Manual,
            ]);
        });

        $message = app()->getLocale() === 'ar'
            ? 'تم استلام طلب تسجيل اللاعب بنجاح! سيتواصل معك فريق الأكاديمية قريباً لتأكيد موعد الحصة التجريبية.'
            : 'Player registration received! Our academy team will contact you shortly to confirm the trial session.';

        return back()->with('public_registration_success', $message);
    }
}
