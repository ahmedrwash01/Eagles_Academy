<?php

declare(strict_types=1);

namespace App\Modules\Pos\Http\Controllers;

use App\Modules\Billing\Queries\PlayerBillingStates;
use App\Modules\Billing\Services\SiblingDiscount;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\Queries\CustomerDues;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CustomerSearchController
{
    public function __invoke(
        Request $request,
        CustomerDues $dues,
        PlayerBillingStates $billingStates,
        SiblingDiscount $siblingDiscount,
    ): JsonResponse {
        $q = trim($request->string('q')->toString());
        if ($q === '') {
            return response()->json(['players' => []]);
        }

        $players = Player::query()
            ->with('guardian:id,name,phone')
            ->where(static function ($query) use ($q): void {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('jersey_number', $q)
                    ->orWhereHas('guardian', static function ($gq) use ($q): void {
                        $gq->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%");
                    });
            })
            ->orderBy('name')
            ->limit(10)
            ->get();

        $billing = $billingStates->forPlayers($players->pluck('id')->all());

        return response()->json([
            'players' => $players->map(static function (Player $p) use ($dues, $billing, $siblingDiscount): array {
                $sib = $siblingDiscount->forPlayer($p, '100.00');

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'jersey_number' => $p->jersey_number,
                    'birth_year' => $p->birth_date->year,
                    'guardian_name' => $p->guardian?->name,
                    'guardian_phone' => $p->guardian?->phone,
                    'status' => $p->status->value,
                    'billing' => $billing[$p->id] ?? null,
                    'sibling_available' => (float) $sib['discount'] > 0,
                    'dues' => $dues->forPlayer($p),
                ];
            })->values(),
        ]);
    }
}
