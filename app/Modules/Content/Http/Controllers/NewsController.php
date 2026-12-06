<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Content\Actions\DeleteNews;
use App\Modules\Content\Actions\SaveNews;
use App\Modules\Content\Enums\NewsCategory;
use App\Modules\Content\Enums\NewsStatus;
use App\Modules\Content\Http\Requests\SaveNewsRequest;
use App\Modules\Content\Models\NewsPost;
use App\Modules\Content\Queries\NewsList;
use App\Modules\Content\Services\ContentTabRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class NewsController
{
    public function index(
        Request $request,
        NewsList $newsList,
        ContentTabRegistry $tabs,
        AccessService $access,
    ): View {
        $status = $request->string('status')->toString() ?: null;
        $category = $request->string('category')->toString() ?: null;
        $search = $request->string('search')->toString() ?: null;
        $postId = $request->integer('post');

        /** @var User $user */
        $user = $request->user();
        $branchScope = $user->is_owner ? null : $user->branch_id;

        $editingPost = $postId > 0 ? NewsPost::query()->with('author')->find($postId) : null;
        if ($editingPost !== null) {
            abort_unless($editingPost->canBeManagedBy($user), 403);
        }

        return view('content::news.index', [
            'tabs' => $tabs->all(),
            'activeTab' => 'news',
            'posts' => $newsList->paginate($status, $category, $search, $branchScope),
            'statusCounts' => $newsList->statusCounts($branchScope),
            'filters' => [
                'status' => $status,
                'category' => $category,
                'search' => $search,
            ],
            'categories' => NewsCategory::cases(),
            'statuses' => NewsStatus::cases(),
            'editingPost' => $editingPost,
            'creating' => $editingPost === null && $request->boolean('new'),
            'canOpenAcademyPages' => $access->canAccess($user, PageKey::AcademyPages),
        ]);
    }

    public function store(SaveNewsRequest $request, SaveNews $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $branchId = $user->is_owner ? ($request->filled('branch_id') ? $request->integer('branch_id') : null) : $user->branch_id;
        $post = $action->handle(null, $request->toDto(), $user->id, $branchId);

        return redirect()
            ->route('content.news.index', ['post' => $post->id])
            ->with('status', __('content::messages.flash.news_saved'));
    }

    public function update(SaveNewsRequest $request, NewsPost $post, SaveNews $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($post->canBeManagedBy($user), 403);
        $updated = $action->handle($post, $request->toDto(), $user->id);

        return redirect()
            ->route('content.news.index', ['post' => $updated->id])
            ->with('status', __('content::messages.flash.news_saved'));
    }

    public function destroy(Request $request, NewsPost $post, DeleteNews $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($post->canBeManagedBy($user), 403);
        $action->handle($post);

        return redirect()
            ->route('content.news.index')
            ->with('status', __('content::messages.flash.news_deleted'));
    }
}
