<?php

declare(strict_types=1);

namespace App\Modules\Pos\Services;

use App\Modules\Players\Models\Player;
use App\Modules\Pos\Contracts\PlayerDueProvider;
use App\Modules\Pos\DTOs\DueItem;

final class DueRegistry
{
    /** @var list<PlayerDueProvider> */
    private array $providers = [];

    /**
     * @param  iterable<PlayerDueProvider>  $providers
     */
    public function __construct(iterable $providers)
    {
        foreach ($providers as $provider) {
            $this->providers[] = $provider;
        }
    }

    /**
     * @return list<DueItem>
     */
    public function forPlayer(Player $player): array
    {
        $dues = [];
        foreach ($this->providers as $provider) {
            foreach ($provider->dues($player) as $item) {
                $dues[] = $item;
            }
        }

        return $dues;
    }
}
