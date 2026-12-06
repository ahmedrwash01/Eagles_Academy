<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Pos;

use App\Modules\Academy\Models\Branch;
use App\Modules\Billing\Actions\ConfirmPayment;
use App\Modules\Billing\Actions\RecordPayment;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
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
use App\Modules\PrivateBookings\Actions\CancelPrivateBooking;
use App\Modules\PrivateBookings\Actions\CreatePrivateBooking;
use App\Modules\PrivateBookings\DTOs\NewBooking;
use App\Modules\PrivateBookings\Enums\BookingFocus;
use App\Modules\PrivateBookings\Enums\BookingSource;
use App\Modules\PrivateBookings\Enums\BookingStatus;
use App\Modules\PrivateBookings\Models\PrivateBooking;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use Illuminate\Support\Collection;

final readonly class PrivatePackageSaleHandler implements SaleHandler
{
    public function __construct(
        private RecordPayment $recordPayment,
        private ConfirmPayment $confirmPayment,
        private CreatePrivateBooking $createBooking,
        private CancelPrivateBooking $cancelBooking,
    ) {}

    public function kind(): SaleKind
    {
        return SaleKind::PrivatePackage;
    }

    public function category(): CatalogCategory
    {
        return CatalogCategory::Private;
    }

    public function catalog(Branch $branch): Collection
    {
        return PrivatePackage::query()
            ->where('is_active', true)
            ->orderBy('location')
            ->orderBy('sessions_count')
            ->get()
            ->map(static fn (PrivatePackage $pkg): CatalogItem => new CatalogItem(
                kind: SaleKind::PrivatePackage,
                category: CatalogCategory::Private,
                itemId: $pkg->id,
                name: __($pkg->location->labelKey()).' - '.__('private-bookings::messages.package_line', [
                    'location' => __($pkg->location->labelKey()),
                    'count' => $pkg->sessions_count,
                ]),
                subtitle: __($pkg->location->labelKey()),
                price: (string) $pkg->price,
                tag: __('pos::messages.catalog.package_tag'),
                allowsWalkIn: false,
            ));
    }

    public function quote(CartLine $line, ?Player $player): QuotedLine
    {
        $pkg = PrivatePackage::query()->find($line->itemId);
        if ($pkg === null || $line->quantity !== 1) {
            return new QuotedLine($line->kind, $line->itemId, null, $line->quantity, '0.00', '0.00', '', '', errors: [__('pos::messages.errors.invalid_item')]);
        }

        $ar = __('private-bookings::messages.package_line', ['location' => __($pkg->location->labelKey(), [], 'ar'), 'count' => $pkg->sessions_count], 'ar');
        $en = __('private-bookings::messages.package_line', ['location' => __($pkg->location->labelKey(), [], 'en'), 'count' => $pkg->sessions_count], 'en');

        return new QuotedLine(
            kind: $line->kind,
            itemId: $pkg->id,
            size: null,
            quantity: 1,
            unitPrice: (string) $pkg->price,
            grossTotal: (string) $pkg->price,
            titleAr: is_string($ar) ? $ar : 'Private package',
            titleEn: is_string($en) ? $en : 'Private package',
            netTotal: (string) $pkg->price,
        );
    }

    public function settle(PosInvoiceLine $line, SaleContext $context): Payment
    {
        $pkg = PrivatePackage::query()->findOrFail((int) $line->item_id);
        $payment = $this->recordPayment->execute(
            purpose: PaymentPurpose::PrivatePackage,
            amount: (string) $line->net_total,
            method: $context->method,
            source: PaymentSource::Pos,
            player: $context->player,
            description: $line->title_en,
        );
        $payment->forceFill(['pos_invoice_id' => $context->invoice->id])->save();
        $this->confirmPayment->execute($payment, $context->cashierId);

        $bookingId = null;
        if ($context->player !== null) {
            $booking = $this->createBooking->execute(new NewBooking(
                playerId: $context->player->id,
                packageId: $pkg->id,
                focus: BookingFocus::General,
                source: BookingSource::Pos,
                paymentId: $payment->id,
            ));
            $bookingId = $booking->id;
        }

        $line->forceFill(['meta' => ['booking_id' => $bookingId], 'payment_id' => $payment->id])->save();

        return $payment->refresh();
    }

    public function reverse(PosInvoiceLine $line): void
    {
        $bookingId = $line->meta['booking_id'] ?? null;
        if ($bookingId !== null) {
            $booking = PrivateBooking::withoutBranchScope()->find($bookingId);
            if ($booking !== null && $booking->status !== BookingStatus::Cancelled) {
                $this->cancelBooking->execute($booking, (int) auth()->id(), 'POS return');
            }
        }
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
