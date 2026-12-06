<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Contracts\AutomaticNotification;

final class AutomaticNotificationRegistry
{
    /** @param iterable<AutomaticNotification> $rules */
    public function __construct(
        private readonly iterable $rules,
    ) {}

    /** @return list<AutomaticNotification> */
    public function all(): array
    {
        $items = [];
        foreach ($this->rules as $rule) {
            $items[] = $rule;
        }

        usort($items, static function (AutomaticNotification $a, AutomaticNotification $b): int {
            if ($a->group() !== $b->group()) {
                return $a->group() === 'primary' ? -1 : 1;
            }

            return $a->order() <=> $b->order();
        });

        return $items;
    }

    /** @return list<AutomaticNotification> */
    public function byGroup(string $group): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (AutomaticNotification $r): bool => $r->group() === $group,
        ));
    }

    public function find(string $key): ?AutomaticNotification
    {
        foreach ($this->rules as $rule) {
            if ($rule->key() === $key) {
                return $rule;
            }
        }

        return null;
    }

    /** @return list<AutomaticNotification> */
    public function forEvent(string $eventClass): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (AutomaticNotification $r): bool => in_array($eventClass, $r->events(), true),
        ));
    }

    /** @return list<class-string> */
    public function subscribedEvents(): array
    {
        $events = [];
        foreach ($this->rules as $rule) {
            foreach ($rule->events() as $eventClass) {
                $events[$eventClass] = true;
            }
        }

        return array_keys($events);
    }
}
