<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Http\Requests;

use App\Modules\Coaches\Http\Requests\Concerns\SharesCoachRules;
use App\Modules\Coaches\Models\Coach;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateCoachRequest extends FormRequest
{
    use SharesCoachRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Coach|null $coach */
        $coach = $this->route('coach');

        return $this->baseRules($coach);
    }
}
