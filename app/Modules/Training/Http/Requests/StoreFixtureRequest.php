<?php

declare(strict_types=1);

namespace App\Modules\Training\Http\Requests;

use App\Modules\Training\Http\Requests\Concerns\SharesFixtureRules;
use Illuminate\Foundation\Http\FormRequest;

final class StoreFixtureRequest extends FormRequest
{
    use SharesFixtureRules;

    public function authorize(): bool
    {
        return true;
    }
}
