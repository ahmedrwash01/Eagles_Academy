<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Contracts\AudienceResolver;
use InvalidArgumentException;

final class AudienceResolverRegistry
{
    /** @param iterable<AudienceResolver> $resolvers */
    public function __construct(
        private readonly iterable $resolvers,
    ) {}

    public function get(string $type): AudienceResolver
    {
        foreach ($this->resolvers as $resolver) {
            if ($resolver->type() === $type) {
                return $resolver;
            }
        }

        throw new InvalidArgumentException("Unknown audience resolver: {$type}");
    }
}
