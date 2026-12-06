<?php

declare(strict_types=1);

namespace App\Modules\Trips\Ledger;

use App\Modules\Billing\Contracts\PlayerLedgerContributor;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Players\Models\Player;
use App\Modules\Shared\Support\Format;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Models\TripRegistration;

final class TripLedgerContributor implements PlayerLedgerContributor
{
    public function entries(Player $player): array
    {
        $registrations = TripRegistration::query()
            ->with(['trip', 'payment'])
            ->where('player_id', $player->id)
            ->where('status', RegistrationStatus::Registered->value)
            ->get();

        $entries = [];

        foreach ($registrations as $reg) {
            if ($reg->payment !== null && $reg->payment->status === PaymentStatus::Confirmed) {
                continue;
            }

            $trip = $reg->trip;
            $dueDate = $trip->payment_due_on ?? $trip->starts_on;
            $isOverdue = $dueDate->isBefore(today());

            $entries[] = [
                'sortAt' => $dueDate->getTimestamp(),
                'title' => $trip->title.' - '.__('trips::messages.pos.pay_before', ['date' => Format::date($dueDate)]),
                'dateLabel' => Format::date($dueDate),
                'methodLabel' => null,
                'amountLabel' => Format::money($reg->amount),
                'statusLabel' => __('billing::messages.ledger.unpaid'),
                'badgeVariant' => $isOverdue ? 'soft-red' : 'warning',
            ];
        }

        return $entries;
    }
}
