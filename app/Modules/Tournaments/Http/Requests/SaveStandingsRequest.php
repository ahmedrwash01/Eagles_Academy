<?php

declare(strict_types=1);

namespace App\Modules\Tournaments\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SaveStandingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'rows' => ['present', 'array'],
            'rows.*.team_name' => ['required', 'string', 'max:120', 'distinct'],
            'rows.*.team_id' => ['nullable', 'integer', Rule::exists('teams', 'id')],
            'rows.*.played' => ['required', 'integer', 'min:0'],
            'rows.*.won' => ['required', 'integer', 'min:0'],
            'rows.*.drawn' => ['required', 'integer', 'min:0'],
            'rows.*.lost' => ['required', 'integer', 'min:0'],
            'rows.*.goals_for' => ['required', 'integer', 'min:0'],
            'rows.*.goals_against' => ['required', 'integer', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ((array) $this->input('rows', []) as $index => $row) {
                    $played = (int) ($row['played'] ?? 0);
                    $sum = (int) ($row['won'] ?? 0) + (int) ($row['drawn'] ?? 0) + (int) ($row['lost'] ?? 0);
                    if ($played !== $sum) {
                        $validator->errors()->add("rows.{$index}.played", __('tournaments::messages.errors.played_mismatch'));
                    }
                }
            },
        ];
    }

    /** @return list<array{team_name: string, team_id: int|null, played: int, won: int, drawn: int, lost: int, goals_for: int, goals_against: int}> */
    public function rows(): array
    {
        $out = [];
        foreach ((array) $this->validated('rows', []) as $row) {
            $out[] = [
                'team_name' => trim((string) $row['team_name']),
                'team_id' => isset($row['team_id']) && $row['team_id'] !== '' ? (int) $row['team_id'] : null,
                'played' => (int) $row['played'],
                'won' => (int) $row['won'],
                'drawn' => (int) $row['drawn'],
                'lost' => (int) $row['lost'],
                'goals_for' => (int) $row['goals_for'],
                'goals_against' => (int) $row['goals_against'],
            ];
        }

        return $out;
    }
}
