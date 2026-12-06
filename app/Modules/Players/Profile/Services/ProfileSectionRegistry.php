<?php

declare(strict_types=1);

namespace App\Modules\Players\Profile\Services;

use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Players\Models\Player;
use App\Modules\Players\Profile\Contracts\ProfileSection;
use App\Modules\Players\Profile\Enums\ProfileSlot;

final readonly class ProfileSectionRegistry
{
    /**
     * @param  iterable<ProfileSection>  $sections
     */
    public function __construct(
        private AccessService $accessService,
        private iterable $sections = [],
    ) {}

    /**
     * @return array<string, list<array{key: string, view: string, data: array<string, mixed>}>>
     */
    public function groupedFor(User $user, Player $player): array
    {
        $grouped = [];
        foreach (ProfileSlot::cases() as $slot) {
            $grouped[$slot->value] = [];
        }

        $allowed = [];
        foreach ($this->sections as $section) {
            if ($this->accessService->canAccess($user, $section->page())) {
                $allowed[] = $section;
            }
        }

        usort($allowed, fn (ProfileSection $a, ProfileSection $b): int => $a->order() <=> $b->order());

        foreach ($allowed as $section) {
            $grouped[$section->slot()->value][] = [
                'key' => $section->key(),
                'view' => $section->view(),
                'data' => $section->data($player),
            ];
        }

        return $grouped;
    }
}
