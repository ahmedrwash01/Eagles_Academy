<?php

declare(strict_types=1);

namespace App\Modules\Pos\Contracts;

use App\Modules\Academy\Models\Branch;
use App\Modules\Billing\Models\Payment;
use App\Modules\Players\Models\Player;
use App\Modules\Pos\DTOs\CartLine;
use App\Modules\Pos\DTOs\CatalogItem;
use App\Modules\Pos\DTOs\QuotedLine;
use App\Modules\Pos\DTOs\SaleContext;
use App\Modules\Pos\Enums\CatalogCategory;
use App\Modules\Pos\Enums\SaleKind;
use App\Modules\Pos\Models\PosInvoiceLine;
use Illuminate\Support\Collection;

interface SaleHandler
{
    public function kind(): SaleKind;

    public function category(): CatalogCategory;

    /**
     * @return Collection<int, CatalogItem>
     */
    public function catalog(Branch $branch): Collection;

    public function quote(CartLine $line, ?Player $player): QuotedLine;

    public function settle(PosInvoiceLine $line, SaleContext $context): Payment;

    public function reverse(PosInvoiceLine $line): void;

    public function allowsWalkIn(): bool;

    public function isReturnable(): bool;
}
