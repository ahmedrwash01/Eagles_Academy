<?php

declare(strict_types=1);

namespace App\Modules\Trips\Pos;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Contracts\PlayerDueProvider;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\DueItem;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Shared\Support\Format;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Models\TripRegistration;

final class TripDueProvider implements PlayerDueProvider
{
    public function dues(Player $player): array
    {
        $registrations = TripRegistration::query()
            ->with(['trip', 'payment'])
            ->where('player_id', $player->id)
            ->where('status', RegistrationStatus::Registered->value)
            ->get()
            ->filter(static fn (TripRegistration $reg): bool => $reg->payment === null || $reg->payment->status !== PaymentStatus::Confirmed);

        $items = [];
        foreach ($registrations as $reg) {
            $trip = $reg->trip;
            $dueLabel = $trip->payment_due_on !== null
                ? __('trips::messages.pos.pay_before', ['date' => Format::date($trip->payment_due_on)])
                : Format::date($trip->starts_on);

            $items[] = new DueItem(
                title: $trip->title,
                subtitle: $reg->source->label().' · '.$dueLabel,
                amount: (string) $reg->amount,
                badge: __('trips::messages.pos.unpaid_badge'),
                badgeVariant: 'warning',
                action: 'add_to_invoice',
                cartLine: new CartLine(SaleKind::Trip, $trip->id),
            );
        }

        return $items;
    }
}
