<?php

declare(strict_types=1);

namespace App\Modules\Shared\Http\ViewComposers;

use App\Modules\Access\Models\User;
use App\Modules\Shared\Services\SidebarBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final readonly class SidebarComposer
{
    public function __construct(
        private SidebarBuilder $sidebarBuilder,
    ) {}

    public function compose(View $view): void
    {
        $user = Auth::user();

        $view->with('sidebarUser', $user instanceof User ? $user : null);
        $view->with(
            'sidebarGroups',
            $user instanceof User ? $this->sidebarBuilder->build($user) : [],
        );
    }
}
