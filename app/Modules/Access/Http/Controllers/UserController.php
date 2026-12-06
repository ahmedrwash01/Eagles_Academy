<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Actions\CreateUser;
use App\Modules\Access\Actions\UpdateUser;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Enums\PermissionTemplate;
use App\Modules\Access\Http\Requests\StoreUserRequest;
use App\Modules\Access\Http\Requests\UpdateUserRequest;
use App\Modules\Access\Models\User;
use App\Modules\Access\Queries\UsersList;
use App\Modules\Access\Services\UserPolicyService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class UserController
{
    public function index(Request $request, UsersList $query, UserPolicyService $policy): View
    {
        /** @var User $actor */
        $actor = $request->user();

        $filters = [
            'search' => $request->string('search')->toString(),
            'branch_id' => $request->input('branch_id'),
            'status' => $request->string('status', 'all')->toString(),
        ];

        $branches = Branch::query()
            ->when(! $actor->is_owner, fn ($q) => $q->whereKey($actor->branch_id))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $grantablePages = array_values(array_filter(
            PageKey::cases(),
            fn (PageKey $page): bool => $policy->canGrantPage($actor, $page),
        ));

        return view('access::users.index', [
            'actor' => $actor,
            'users' => $query->execute($actor, $filters),
            'filters' => $filters,
            'branches' => $branches,
            'templates' => PermissionTemplate::cases(),
            'allPages' => PageKey::cases(),
            'grantablePages' => array_map(static fn (PageKey $p): string => $p->value, $grantablePages),
            'policy' => $policy,
        ]);
    }

    public function store(StoreUserRequest $request, CreateUser $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $branchId = $actor->is_owner ? (int) $validated['branch_id'] : (int) $actor->branch_id;
        $validated['branch_id'] = $branchId;

        /** @var list<string> $pages */
        $pages = $validated['pages'] ?? [];
        $result = $action->handle($actor, $validated, $pages);

        return redirect()->route('users.index')->with([
            'status' => __('access::messages.flash.created', ['name' => $result['user']->name]),
            'one_time_password' => $result['plainPassword'],
            'one_time_password_user' => $result['user']->name,
            'one_time_password_username' => $result['user']->username,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUser $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($actor, $user, $request->validated());
        } catch (DomainException $e) {
            return redirect()->route('users.index')->withErrors(['user' => $e->getMessage()]);
        }

        return redirect()->route('users.index')
            ->with('status', __('access::messages.flash.updated', ['name' => $user->name]));
    }
}
