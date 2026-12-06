<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\DTOs\PriceUpdate;
use App\Modules\Billing\Models\OfferPriceChange;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use App\Modules\Settings\Enums\SettingKey;
use App\Modules\Settings\Services\SettingsRepository;
use Illuminate\Support\Facades\DB;

final readonly class UpdateOfferPrices
{
    public function __construct(private SettingsRepository $settings) {}

    /**
     * @param  list<PriceUpdate>  $updates
     */
    public function execute(
        array $updates,
        string $featuresAr,
        string $featuresEn,
        int $changedByUserId,
    ): void {
        DB::transaction(function () use ($updates, $featuresAr, $featuresEn, $changedByUserId): void {
            foreach ($updates as $update) {
                $model = $update->subjectType === 'plan'
                    ? SubscriptionPlan::query()->findOrFail($update->subjectId)
                    : PrivatePackage::query()->findOrFail($update->subjectId);

                $oldPrice = (string) $model->price;
                $newPrice = number_format((float) $update->price, 2, '.', '');

                $model->forceFill([
                    'price' => $newPrice,
                    'is_active' => $update->isActive,
                ])->save();

                if ($oldPrice !== $newPrice) {
                    OfferPriceChange::query()->create([
                        'subject_type' => $update->subjectType,
                        'subject_id' => $update->subjectId,
                        'old_price' => $oldPrice,
                        'new_price' => $newPrice,
                        'changed_by' => $changedByUserId,
                        'created_at' => now(),
                    ]);
                }
            }

            $this->settings->set(SettingKey::SubscriptionFeaturesAr, trim($featuresAr));
            $this->settings->set(SettingKey::SubscriptionFeaturesEn, trim($featuresEn));
        });
    }
}
