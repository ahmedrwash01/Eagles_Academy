<?php

declare(strict_types=1);

namespace App\Modules\Training\Http\Requests;

use App\Modules\Training\Http\Requests\Concerns\SharesPitchRules;
use Illuminate\Foundation\Http\FormRequest;

final class UpdatePitchRequest extends FormRequest
{
    use SharesPitchRules;

    public function authorize(): bool
    {
        return true;
    }
}
