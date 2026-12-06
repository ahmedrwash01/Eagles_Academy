<?php

declare(strict_types=1);

namespace App\Modules\Forum\Http\Controllers;

use App\Modules\Forum\Actions\CancelForumEvent;
use App\Modules\Forum\Actions\UnpublishForumEvent;
use App\Modules\Forum\Models\ForumEvent;
use Illuminate\Http\RedirectResponse;

final class ForumEventStatusController
{
    public function unpublish(ForumEvent $event, UnpublishForumEvent $action): RedirectResponse
    {
        $action->handle($event);

        return redirect()->route('content.forum.index', ['item' => $event->id])
            ->with('status', __('forum::messages.flash.unpublished'));
    }

    public function cancel(ForumEvent $event, CancelForumEvent $action): RedirectResponse
    {
        $action->handle($event);

        return redirect()->route('content.forum.index', ['item' => $event->id])
            ->with('status', __('forum::messages.flash.cancelled'));
    }
}
