<?php

declare(strict_types=1);

namespace App\Modules\Activity\Services;

use App\Modules\Activity\Contracts\ActivityRule;

final class ActivityRegistry
{
    /** @var list<ActivityRule> */
    private array $rules = [];

    /** @param iterable<ActivityRule> $rules */
    public function __construct(iterable $rules)
    {
        foreach ($rules as $rule) {
            $this->rules[] = $rule;
        }
    }

    /** @return list<ActivityRule> */
    public function all(): array
    {
        return $this->rules;
    }

    /**
     * @param  class-string  $eventClass
     * @return list<ActivityRule>
     */
    public function forEvent(string $eventClass): array
    {
        return array_values(array_filter(
            $this->rules,
            static fn (ActivityRule $rule): bool => $rule->eventClass() === $eventClass,
        ));
    }

    /** @return list<class-string> */
    public function eventClasses(): array
    {
        return array_values(array_unique(array_map(
            static fn (ActivityRule $rule): string => $rule->eventClass(),
            $this->rules,
        )));
    }
}
