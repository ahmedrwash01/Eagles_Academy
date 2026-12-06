<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Requests;

use App\Modules\Players\Http\Requests\Concerns\SharesPlayerRules;
use Illuminate\Foundation\Http\FormRequest;

final class StorePlayerRequest extends FormRequest
{
    use SharesPlayerRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge(
            $this->sharedPlayerRules(requireCertificateOnActivate: true),
            ['activate_now' => ['nullable', 'boolean']],
        );
    }
}
