<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Modules\Access\Models\User;
use App\Modules\Content\Actions\UnpublishNews;
use App\Modules\Content\Models\NewsPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class NewsPublicationController
{
    public function unpublish(Request $request, NewsPost $post, UnpublishNews $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($post->canBeManagedBy($user), 403);
        $action->handle($post);

        return redirect()
            ->route('content.news.index', ['post' => $post->id])
            ->with('status', __('content::messages.flash.news_unpublished'));
    }
}
