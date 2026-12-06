<?php

declare(strict_types=1);

namespace App\Modules\Finance\DTOs;

use App\Modules\Finance\Enums\PaidFrom;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;

final readonly class ExpenseData
{
    public function __construct(
        public int $categoryId,
        public string $amount,
        public CarbonImmutable $spentOn,
        public string $description,
        public PaidFrom $paidFrom,
        public ?int $paymentAccountId = null,
        public ?UploadedFile $receipt = null,
        public bool $removeReceipt = false,
    ) {}
}
