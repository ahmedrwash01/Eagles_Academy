<?php

declare(strict_types=1);

namespace App\Modules\Trips\Pos;

use App\Modules\Academy\Models\Branch;
use App\Modules\Billing\Actions\ConfirmPayment;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Contracts\SaleHandler;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\CatalogItem;
use App\Modules\Pos\DTOs\QuotedLine;
use App\Modules\Pos\DTOs\SaleContext;
use App\Modules\Pos\Enums\CatalogCategory;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Models\PosInvoiceLine;
use App\Modules\Shared\Support\Format;
use App\Modules\Trips\Actions\RegisterPlayerForTrip;
use App\Modules\Trips\Enums\RegistrationSource;
use App\Modules\Trips\Enums\RegistrationStatus;
use App\Modules\Trips\Enums\TripStatus;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripRegistration;
use App\Modules\Trips\Support\TripState;
use Illuminate\Support\Collection;

final readonly class TripSaleHandler implements SaleHandler
{
    public function __construct(
        private RegisterPlayerForTrip $register,
        private RecordPayment $recordPayment,
        private ConfirmPayment $confirmPayment,
    ) {}

    public function kind(): SaleKind
    {
        return SaleKind::Trip;
    }

    public function category(): CatalogCategory
    {
        return CatalogCategory::Trips;
    }

    public function catalog(Branch $branch): Collection
    {
        return Trip::withoutBranchScope()
            ->where('branch_id', $branch->id)
            ->where('status', TripStatus::Published->value)
            ->withCount('activeRegistrations')
            ->orderBy('starts_on')
            ->get()
            ->filter(static fn (Trip $t): bool => TripState::derive($t, (int) $t->active_registrations_count) === TripState::OPEN)
            ->map(static function (Trip $t): CatalogItem {
                $left = max(0, $t->seats_total - (int) $t->active_registrations_count);

                return new CatalogItem(
                    kind: SaleKind::Trip,
                    category: CatalogCategory::Trips,
                    itemId: $t->id,
                    name: $t->title,
                    subtitle: Format::date($t->starts_on).' · '.__('trips::messages.pos.seats_left', ['count' => $left]),
                    price: (string) $t->price,
                    allowsWalkIn: false,
                );
            })
            ->values();
    }

    public function quote(CartLine $line, ?Player $player): QuotedLine
    {
        $trip = Trip::withoutBranchScope()->withCount('activeRegistrations')->find($line->itemId);
        if ($trip === null || $player === null) {
            return new QuotedLine($line->kind, $line->itemId, null, 1, '0.00', '0.00', '', '', errors: [__('trips::messages.errors.invalid_trip')]);
        }

        $reg = TripRegistration::query()->with('payment')->where('trip_id', $trip->id)->where('player_id', $player->id)->where('status', RegistrationStatus::Registered->value)->first();
        if ($reg !== null && $reg->payment?->status === PaymentStatus::Confirmed) {
            return new QuotedLine($line->kind, $line->itemId, null, 1, '0.00', '0.00', $trip->title_ar, $trip->title_en ?? $trip->title_ar, errors: [__('trips::messages.errors.already_paid')]);
        }

        if ($reg === null && TripState::derive($trip, (int) $trip->active_registrations_count) !== TripState::OPEN) {
            return new QuotedLine($line->kind, $line->itemId, null, 1, '0.00', '0.00', $trip->title_ar, $trip->title_en ?? $trip->title_ar, errors: [__('trips::messages.errors.registration_closed')]);
        }

        $price = $reg !== null ? (string) $reg->amount : (string) $trip->price;

        return new QuotedLine($line->kind, $trip->id, null, 1, $price, $price, $trip->title_ar, $trip->title_en ?? $trip->title_ar, netTotal: $price);
    }

    public function settle(PosInvoiceLine $line, SaleContext $context): Payment
    {
        $trip = Trip::withoutBranchScope()->findOrFail((int) $line->item_id);
        $player = Player::withoutBranchScope()->findOrFail((int) $context->invoice->player_id);
        $existing = TripRegistration::query()->where('trip_id', $trip->id)->where('player_id', $player->id)->where('status', RegistrationStatus::Registered->value)->first();
        $created = $existing === null;
        $reg = $existing ?? $this->register->handle($trip, $player, RegistrationSource::Pos);

        $payment = $this->recordPayment->execute(PaymentPurpose::Trip, (string) $reg->amount, $context->method, PaymentSource::Pos, $player, description: $trip->title);
        $payment->forceFill(['pos_invoice_id' => $context->invoice->id])->save();
        $confirmed = $this->confirmPayment->execute($payment, $context->cashierId)['payment'];
        $reg->update(['payment_id' => $confirmed->id]);
        $line->forceFill(['payment_id' => $confirmed->id, 'meta' => ['registration_id' => $reg->id, 'created_registration' => $created]])->save();

        return $confirmed;
    }

    public function reverse(PosInvoiceLine $line): void
    {
        $meta = $line->meta ?? [];
        $reg = isset($meta['registration_id']) ? TripRegistration::query()->find((int) $meta['registration_id']) : null;
        if ($reg === null) {
            return;
        }
        $created = (bool) ($meta['created_registration'] ?? false);
        $reg->update($created
            ? ['status' => RegistrationStatus::Cancelled, 'cancelled_at' => now(), 'payment_id' => null]
            : ['payment_id' => null]);
    }

    public function allowsWalkIn(): bool
    {
        return false;
    }

    public function isReturnable(): bool
    {
        return true;
    }
}
