<?php

declare(strict_types=1);

namespace App\Modules\Pos\Services;

use App\Modules\Academy\Models\Branch;
use App\Modules\Pos\Contracts\SaleHandler;
use App\Modules\Pos\DTOs\CatalogItem;
use App\Modules\Pos\Enums\CatalogCategory;
use App\Modules\Pos\Enums\SaleKind;
use Illuminate\Support\Collection;
use InvalidArgumentException;

final class CatalogRegistry
{
    /** @var array<string, SaleHandler> */
    private array $handlers = [];

    /**
     * @param  iterable<SaleHandler>  $handlers
     */
    public function __construct(iterable $handlers)
    {
        foreach ($handlers as $handler) {
            $this->handlers[$handler->kind()->value] = $handler;
        }
    }

    public function handler(SaleKind $kind): SaleHandler
    {
        return $this->handlers[$kind->value]
            ?? throw new InvalidArgumentException("No SaleHandler registered for {$kind->value}");
    }

    /**
     * @return Collection<int, CatalogItem>
     */
    public function all(Branch $branch): Collection
    {
        $items = collect();
        foreach ($this->handlers as $handler) {
            $items = $items->merge($handler->catalog($branch));
        }

        return $items->values();
    }

    /**
     * @return list<CatalogCategory>
     */
    public function categories(): array
    {
        $present = [];
        foreach ($this->handlers as $handler) {
            $present[$handler->category()->value] = $handler->category();
        }

        $ordered = [];
        foreach (CatalogCategory::cases() as $category) {
            if (isset($present[$category->value])) {
                $ordered[] = $category;
            }
        }

        return $ordered;
    }
}
