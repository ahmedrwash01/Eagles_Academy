<?php

declare(strict_types=1);

namespace App\Modules\Players\Profile\Services;

use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Profile\Contracts\ProfileHeaderBadge;

final class ProfileHeaderBadgeRegistry
{
    /** @var list<ProfileHeaderBadge> */
    private array $badges = [];

    /**
     * @param  iterable<ProfileHeaderBadge>  $badges
     */
    public function __construct(
        private readonly AccessService $access,
        iterable $badges = [],
    ) {
        foreach ($badges as $badge) {
            $this->badges[] = $badge;
        }
    }

    /**
     * @return list<array{key: string, label: string, variant: string}>
     */
    public function for(User $user, Player $player): array
    {
        $result = [];

        foreach ($this->badges as $badge) {
            if (! $this->access->canAccess($user, $badge->page())) {
                continue;
            }

            $resolved = $badge->resolve($player);
            if ($resolved === null) {
                continue;
            }

            $result[] = [
                'key' => $badge->key(),
                'label' => $resolved['label'],
                'variant' => $resolved['variant'] ?? 'neutral',
            ];
        }

        return $result;
    }
}
