<?php

declare(strict_types=1);

namespace App\Modules\Access\Services;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;

final readonly class AccessService
{
    public function canAccess(User $user, PageKey $page): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->is_owner) {
            return true;
        }

        if ($user->relationLoaded('pageAccesses')) {
            return $user->pageAccesses->contains(
                fn (UserPageAccess $access): bool => $access->page === $page,
            );
        }

        return $user->pageAccesses()
            ->where('page', $page->value)
            ->exists();
    }

    /**
     * @return list<PageKey>
     */
    public function accessiblePages(User $user): array
    {
        if (! $user->is_active) {
            return [];
        }

        if ($user->is_owner) {
            return PageKey::cases();
        }

        $granted = $user->relationLoaded('pageAccesses')
            ? $user->pageAccesses->map(fn (UserPageAccess $access): PageKey => $access->page)->all()
            : $user->pageAccesses()->pluck('page')
                ->map(fn (mixed $value): PageKey => $value instanceof PageKey ? $value : PageKey::from((string) $value))
                ->all();

        return array_values(array_filter(
            PageKey::cases(),
            fn (PageKey $page): bool => in_array($page, $granted, true),
        ));
    }
}
