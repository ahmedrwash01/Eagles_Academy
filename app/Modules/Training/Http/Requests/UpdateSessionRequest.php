<?php

declare(strict_types=1);

namespace App\Modules\Training\Http\Requests;

use App\Modules\Training\Http\Requests\Concerns\SharesSessionRules;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateSessionRequest extends FormRequest
{
    use SharesSessionRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->baseRules(false);
    }
}
