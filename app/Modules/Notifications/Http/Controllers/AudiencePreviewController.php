<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Notifications\DTOs\AudienceSpec;
use App\Modules\Notifications\Services\AudienceResolverRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AudiencePreviewController
{
    public function __invoke(Request $request, CurrentBranch $branch, AudienceResolverRegistry $registry): JsonResponse
    {
        $type = $request->string('audience_type')->toString() ?: 'all';
        $ref = match ($type) {
            'team' => ['team_id' => $request->integer('team_id')],
            'players_list' => ['player_ids' => array_map('intval', (array) $request->input('player_ids', []))],
            default => [],
        };

        $spec = new AudienceSpec($type, $ref, $branch->id());
        $resolver = $registry->get($type);
        $count = $resolver->count($spec);
        $label = $resolver->label($spec);

        return response()->json([
            'count' => $count,
            'label' => __($label['key'], $label['params']),
        ]);
    }
}
