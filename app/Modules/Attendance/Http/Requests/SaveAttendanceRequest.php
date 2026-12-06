<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Http\Requests;

use App\Modules\Attendance\DTOs\AttendanceEntryRef;
use App\Modules\Attendance\DTOs\AttendanceInput;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Shared\Enums\RecordedVia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'entry' => ['required', 'string', 'regex:/^(session|fixture)-\d+$/'],
            'version' => ['nullable', 'integer', 'min:1'],
            'statuses' => ['required', 'array', 'min:1'],
            'statuses.*' => ['required', Rule::enum(AttendanceStatus::class)],
        ];
    }

    public function toInput(int $userId): AttendanceInput
    {
        $ref = AttendanceEntryRef::parse((string) $this->validated('entry'));
        $statuses = [];

        foreach ((array) $this->validated('statuses') as $playerId => $status) {
            $statuses[(int) $playerId] = AttendanceStatus::from((string) $status);
        }

        return new AttendanceInput(
            entry: $ref ?? new AttendanceEntryRef('session', 0),
            recordedBy: $userId,
            recordedVia: RecordedVia::Dashboard,
            statuses: $statuses,
            expectedVersion: $this->filled('version') ? (int) $this->validated('version') : null,
        );
    }
}
