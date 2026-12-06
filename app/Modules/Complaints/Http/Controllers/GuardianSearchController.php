<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Http\Controllers;

use App\Modules\Players\Models\Guardian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GuardianSearchController
{
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim($request->string('q')->toString());

        if ($query === '') {
            return response()->json(['items' => []]);
        }

        $term = '%'.$query.'%';

        $guardians = Guardian::query()
            ->with(['players' => static fn ($q) => $q->select(['id', 'guardian_id', 'name'])])
            ->where(static function (Builder $sub) use ($term): void {
                $sub->where('name', 'like', $term)
                    ->orWhere('phone', 'like', $term);
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'phone']);

        return response()->json([
            'items' => $guardians->map(static fn (Guardian $guardian): array => [
                'id' => $guardian->id,
                'name' => $guardian->name,
                'phone' => $guardian->phone,
                'players' => $guardian->players->map(static fn ($player): array => [
                    'id' => $player->id,
                    'name' => $player->name,
                ])->values()->all(),
            ])->values()->all(),
        ]);
    }
}
