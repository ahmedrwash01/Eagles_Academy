<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Modules\AcademyPages\Models\AcademyItem;
use App\Modules\AcademyPages\Models\AcademySection;
use App\Modules\Ratings\Models\RatingCriterion;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\AppConfigRepository;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Http\JsonResponse;

final class AppConfigController
{
    public function __invoke(
        AppConfigRepository $appConfig,
        SettingsRepository $settings,
    ): JsonResponse {
        $locale = app()->getLocale();
        $isEn = $locale === 'en';
        $raw = $appConfig->get();

        $pick = static fn (?string $ar, ?string $en): ?string => $isEn && filled($en)
            ? $en
            : (filled($ar) ? $ar : null);

        $branches = array_map(
            static fn (array $branch): array => [
                'key' => (string) $branch['id'],
                'id' => (string) $branch['id'],
                'name' => $pick($branch['name_ar'], $branch['name_en']) ?? '',
                'phone' => $branch['phone'],
            ],
            $raw['branches'],
        );

        $manualAccounts = array_map(
            static fn (array $account): array => [
                'id' => (string) $account['id'],
                'method' => $account['type'],
                'title' => $account['provider_label'],
                'account_number' => $account['account_identifier'],
                'account_name' => $account['account_name'],
                'instructions' => $pick($account['instructions_ar'], $account['instructions_en']),
                'qr_url' => $account['qr_url'],
            ],
            $raw['payment_accounts'],
        );

        $methods = array_values(array_unique(array_map(
            static fn (array $account): string => (string) $account['method'],
            $manualAccounts,
        )));

        if ($raw['accept_cash_at_academy'] === true && ! in_array('cash', $methods, true)) {
            $methods[] = 'cash';
        }

        $criteria = RatingCriterion::query()
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name_ar', 'name_en'])
            ->map(static fn (RatingCriterion $criterion): array => [
                'key' => (string) $criterion->id,
                'name' => $criterion->name,
            ])
            ->all();

        $headerSection = AcademySection::query()
            ->with(['items' => static fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->where('key', 'header')
            ->first();

        $academyName = $headerSection !== null
            ? $pick($headerSection->title_ar, $headerSection->title_en)
            : null;

        $headerValues = $headerSection !== null
            ? $headerSection->items
                ->map(static fn (AcademyItem $item): ?string => $pick($item->title_ar, $item->title_en))
                ->filter(static fn (?string $v): bool => $v !== null && trim($v) !== '')
                ->values()
                ->all()
            : [];

        $logoPath = (string) config('academy.logo_path', 'images/logo.png');
        $logoUrl = is_file(public_path($logoPath))
            ? asset($logoPath)
            : $raw['splash']['image_url'];

        return response()->json([
            'data' => [
                'academy' => [
                    'name' => $academyName ?? ($isEn ? 'Al-Nosour Football Academy' : 'أكاديمية النسور لكرة القدم'),
                    'logo' => $logoUrl,
                    'values' => $headerValues !== []
                        ? $headerValues
                        : ($isEn
                            ? ['Excellence', 'Ambition', 'Respect', 'Discipline']
                            : ['التميز', 'الطموح', 'الاحترام', 'الانضباط']),
                ],
                'welcome' => [
                    'image' => $raw['splash']['image_url'],
                    'slogan' => $pick($raw['splash']['sentence_ar'], $raw['splash']['sentence_en']) ?? '',
                ],
                'branches' => $branches,
                'registration' => [
                    'min_age' => $raw['registration_age']['min'],
                    'max_age' => $raw['registration_age']['max'],
                    'kit_sizes' => $raw['kit_sizes'],
                    'health_certificate_required' => $settings->bool(SettingKey::HealthCertificateRequired),
                ],
                'payment_methods' => $methods,
                'manual_payment_accounts' => $manualAccounts,
                'cash_at_academy' => $raw['accept_cash_at_academy'],
                'proof_rules' => $raw['proof_rules'],
                'evaluation_criteria' => $criteria,
                'about_app' => $pick($raw['about_app']['ar'], $raw['about_app']['en']) ?? '',
                'min_app_version' => $raw['min_app_version'],
                'maintenance' => [
                    'enabled' => $raw['maintenance']['enabled'],
                    'message' => $raw['maintenance']['enabled']
                        ? $pick($raw['maintenance']['message_ar'], $raw['maintenance']['message_en'])
                        : null,
                ],
            ],
        ]);
    }
}
