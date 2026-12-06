<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Services;

use App\Modules\Access\Models\User;
use App\Modules\Access\Services\AccessService;
use App\Modules\Dashboard\Contracts\DashboardWidget;
use App\Modules\Dashboard\Enums\WidgetSlot;

final readonly class WidgetRegistry
{
    /**
     * @param  iterable<DashboardWidget>  $widgets
     */
    public function __construct(
        private AccessService $accessService,
        private iterable $widgets = [],
    ) {}

    /**
     * @return array<string, list<array{key: string, view: string, data: array<string, mixed>}>>
     */
    public function groupedFor(User $user): array
    {
        $grouped = [];
        foreach (WidgetSlot::cases() as $slot) {
            $grouped[$slot->value] = [];
        }

        $allowed = [];
        foreach ($this->widgets as $widget) {
            if ($this->accessService->canAccess($user, $widget->page())) {
                $allowed[] = $widget;
            }
        }

        usort($allowed, fn (DashboardWidget $a, DashboardWidget $b): int => $a->order() <=> $b->order());

        foreach ($allowed as $widget) {
            $grouped[$widget->slot()->value][] = [
                'key' => $widget->key(),
                'view' => $widget->view(),
                'data' => $widget->data(),
            ];
        }

        return $grouped;
    }
}
