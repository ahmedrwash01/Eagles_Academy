<?php

declare(strict_types=1);

namespace App\Modules\Players\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class EgyptianMobileRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail(__('players::messages.validation.invalid_mobile'));

            return;
        }

        $normalized = PhoneNormalizer::normalize((string) $value);

        if (preg_match('/^01[0125][0-9]{8}$/', $normalized) !== 1) {
            $fail(__('players::messages.validation.invalid_mobile'));
        }
    }
}
