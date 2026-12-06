<?php

declare(strict_types=1);

namespace App\Modules\Players\DTOs;

use App\Modules\Players\Support\PhoneNumber;

final readonly class GuardianData
{
    public string $phone;

    public function __construct(
        string $phone,
        public string $name,
        public ?string $address = null,
    ) {
        $this->phone = PhoneNumber::normalise($phone);
    }
}
