<?php

declare(strict_types=1);

namespace App\Modules\Access\Actions;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Events\UserPagesChanged;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\UserPolicyService;
use DomainException;
use Illuminate\Support\Facades\DB;

final class SyncUserPages
{
    public function __construct(
        private readonly UserPolicyService $policy,
    ) {}

    /** @param list<string> $requestedPages */
    public function handle(User $actor, User $target, array $requestedPages): void
    {
        if (! $this->policy->canEditPages($actor, $target)) {
            throw new DomainException(__('access::messages.errors.cannot_edit_own_pages'));
        }

        $desired = [];
        foreach (array_unique($requestedPages) as $key) {
            $page = PageKey::tryFrom($key);
            if ($page === null) {
                continue;
            }
            if (! $this->policy->canGrantPage($actor, $page)) {
                throw new DomainException(__('access::messages.errors.cannot_grant_page', ['page' => __($page->labelKey())]));
            }
            $desired[] = $page->value;
        }

        /** @var list<string> $current */
        $current = $target->pageAccesses()->pluck('page')->map(static fn ($p): string => $p instanceof PageKey ? $p->value : (string) $p)->all();

        $added = array_values(array_diff($desired, $current));
        $removed = array_values(array_diff($current, $desired));

        DB::transaction(static function () use ($target, $added, $removed): void {
            if ($removed !== []) {
                $target->pageAccesses()->whereIn('page', $removed)->delete();
            }
            foreach ($added as $page) {
                $target->pageAccesses()->create(['page' => $page]);
            }
        });

        if ($added !== [] || $removed !== []) {
            UserPagesChanged::dispatch($target->id, $added, $removed);
        }
    }
}
