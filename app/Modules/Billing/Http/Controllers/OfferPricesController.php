<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Actions\UpdateOfferPrices;
use App\Modules\Billing\DTOs\PriceUpdate;
use App\Modules\Billing\Http\Requests\UpdateOfferPricesRequest;
use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use Illuminate\Http\RedirectResponse;

final class OfferPricesController
{
    public function update(
        UpdateOfferPricesRequest $request,
        UpdateOfferPrices $action,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $updates = [];
        $academyActive = $request->boolean('academy_active');
        foreach ($validated['plans'] as $planId => $row) {
            $updates[] = new PriceUpdate('plan', (int) $planId, (string) $row['price'], $academyActive);
        }

        $packageLocations = PrivatePackage::query()->pluck('location', 'id');
        $inPitchActive = $request->boolean('in_pitch_active');
        $outsideActive = $request->boolean('outside_active');

        foreach ($validated['packages'] as $pkgId => $row) {
            $loc = $packageLocations->get((int) $pkgId);
            $isActive = $loc === PrivateLocation::Outside ? $outsideActive : $inPitchActive;
            $updates[] = new PriceUpdate('package', (int) $pkgId, (string) $row['price'], $isActive);
        }

        $action->execute(
            $updates,
            (string) $validated['features_ar'],
            (string) $validated['features_en'],
            $user->id,
        );

        return back()->with('status', __('billing::messages.flash.offers_updated'));
    }
}
