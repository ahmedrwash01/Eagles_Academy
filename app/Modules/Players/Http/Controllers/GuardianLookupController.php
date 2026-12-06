<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Controllers;

use App\Modules\Players\Models\Guardian;
use App\Modules\Players\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GuardianLookupController
{
    public function __invoke(Request $request): JsonResponse
    {
        $phone = PhoneNumber::normalise((string) $request->query('phone', ''));

        if ($phone === '') {
            return response()->json(['found' => false]);
        }

        $guardian = Guardian::query()
            ->with(['players' => fn ($q) => $q->select(['id', 'guardian_id', 'name'])->orderBy('name')])
            ->where('phone', $phone)
            ->first();

        if (! $guardian instanceof Guardian) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'guardian' => [
                'name' => $guardian->name,
                'address' => $guardian->address,
                'players' => $guardian->players->pluck('name')->values()->all(),
            ],
        ]);
    }
}
