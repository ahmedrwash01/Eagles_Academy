<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Actions\SyncUserPages;
use App\Modules\Access\Http\Requests\SyncPagesRequest;
use App\Modules\Access\Models\User;
use DomainException;
use Illuminate\Http\RedirectResponse;

final class UserPagesController
{
    public function __invoke(SyncPagesRequest $request, User $user, SyncUserPages $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var list<string> $pages */
        $pages = $request->validated('pages', []);

        try {
            $action->handle($actor, $user, $pages);
        } catch (DomainException $e) {
            return redirect()->route('users.index')->withErrors(['pages' => $e->getMessage()]);
        }

        return redirect()->route('users.index')
            ->with('status', __('access::messages.flash.pages_updated', ['name' => $user->name]));
    }
}
