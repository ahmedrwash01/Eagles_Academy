<?php

declare(strict_types=1);

namespace App\Modules\Players\Http\Requests;

use App\Modules\Players\Http\Requests\Concerns\SharesPlayerRules;
use App\Modules\Players\Models\Player;
use Illuminate\Foundation\Http\FormRequest;

final class UpdatePlayerRequest extends FormRequest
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
        /** @var Player|null $player */
        $player = $this->route('player');

        return $this->sharedPlayerRules(ignorePlayerId: $player?->id);
    }
}
