<?php

declare(strict_types=1);

namespace App\Modules\Players\Actions;

use App\Modules\Players\Contracts\KitStockGateway;
use App\Modules\Players\Models\KitDelivery;
use Illuminate\Support\Facades\DB;

final readonly class MarkKitDelivered
{
    public function __construct(private KitStockGateway $kitStock) {}

    public function execute(KitDelivery $kitDelivery, bool $delivered, ?int $userId = null): KitDelivery
    {
        return DB::transaction(function () use ($kitDelivery, $delivered, $userId): KitDelivery {
            $kitDelivery->loadMissing('player');
            $wasDelivered = $kitDelivery->delivered_at !== null;

            if ($delivered && ! $wasDelivered) {
                $this->kitStock->issue($kitDelivery->player, $kitDelivery->item, $userId);
            } elseif (! $delivered && $wasDelivered) {
                $this->kitStock->restock($kitDelivery->player, $kitDelivery->item, $userId);
            }

            $kitDelivery->forceFill([
                'delivered_at' => $delivered ? now() : null,
            ])->save();

            return $kitDelivery->refresh();
        });
    }
}
