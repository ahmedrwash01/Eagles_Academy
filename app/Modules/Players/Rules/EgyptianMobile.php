<?php

declare(strict_types=1);

namespace App\Modules\Players\Rules;

use App\Modules\Players\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class EgyptianMobile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PhoneNumber::isEgyptianMobile($value)) {
            $fail(__('players::messages.validation.invalid_mobile'));
        }
    }
}
