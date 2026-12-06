<?php

declare(strict_types=1);

namespace App\Modules\Forum\Http\Controllers;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Content\Services\ContentTabRegistry;
use App\Modules\Forum\Actions\DeleteForumEvent;
use App\Modules\Forum\Actions\SaveForumEvent;
use App\Modules\Forum\Http\Requests\SaveForumEventRequest;
use App\Modules\Forum\Models\ForumEvent;
use App\Modules\Forum\Queries\ForumEventList;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ForumEventController
{
    public function index(
        Request $request,
        ForumEventList $list,
        ContentTabRegistry $tabs,
        AccessService $access,
    ): View {
        $filter = $request->string('filter')->toString() ?: 'upcoming';
        $search = $request->string('search')->toString() ?: null;
        $itemId = $request->integer('item');
        $selected = $itemId > 0 ? ForumEvent::query()->find($itemId) : null;

        /** @var User $user */
        $user = $request->user();

        return view('forum::index', [
            'tabs' => $tabs->all(),
            'activeTab' => 'forum',
            'events' => $list->paginate($filter, $search),
            'counts' => $list->counts(),
            'filters' => ['filter' => $filter, 'search' => $search],
            'selected' => $selected,
            'creating' => $selected === null && $request->boolean('new'),
            'canOpenAcademyPages' => $access->canAccess($user, PageKey::AcademyPages),
        ]);
    }

    public function store(SaveForumEventRequest $request, CurrentBranch $branch, SaveForumEvent $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $event = $action->handle(null, $request->toDto(), $branch->id(), $user->id);

        return redirect()->route('content.forum.index', ['item' => $event->id])
            ->with('status', __('forum::messages.flash.saved'));
    }

    public function update(SaveForumEventRequest $request, ForumEvent $event, CurrentBranch $branch, SaveForumEvent $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $updated = $action->handle($event, $request->toDto(), $branch->id(), $user->id);

        return redirect()->route('content.forum.index', ['item' => $updated->id])
            ->with('status', __('forum::messages.flash.saved'));
    }

    public function destroy(ForumEvent $event, DeleteForumEvent $action): RedirectResponse
    {
        $action->handle($event);

        return redirect()->route('content.forum.index')
            ->with('status', __('forum::messages.flash.deleted'));
    }
}
