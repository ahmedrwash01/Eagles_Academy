<?php

declare(strict_types=1);

namespace App\Modules\Academy\Http\Requests;

use App\Modules\Academy\Http\Requests\Concerns\SharesTeamRules;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateTeamRequest extends FormRequest
{
    use SharesTeamRules;

    public function authorize(): bool
    {
        return true;
    }
}
