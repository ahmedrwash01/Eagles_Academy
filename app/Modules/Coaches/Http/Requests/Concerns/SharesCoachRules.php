<?php

declare(strict_types=1);

namespace App\Modules\Coaches\Http\Requests\Concerns;

use App\Modules\Academy\Services\CurrentBranch;
use App\Modules\Coaches\DTOs\CoachData;
use App\Modules\Coaches\Models\Coach;
use App\Modules\Players\Rules\EgyptianMobile;
use App\Modules\Players\Support\PhoneNumber;
use Illuminate\Validation\Rule;

trait SharesCoachRules
{
    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge(['phone' => PhoneNumber::normalise((string) $this->input('phone'))]);
        }

        if ($this->has('username') && $this->input('username') !== null) {
            $this->merge(['username' => strtolower(trim((string) $this->input('username')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function baseRules(?Coach $coach = null): array
    {
        $branchId = app(CurrentBranch::class)->id();

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required',
                'string',
                new EgyptianMobile,
                Rule::unique('coaches', 'phone')
                    ->where('branch_id', $branchId)
                    ->whereNull('deleted_at')
                    ->ignore($coach?->id),
            ],
            'title_ar' => ['required', 'string', 'max:120'],
            'title_en' => ['required', 'string', 'max:120'],
            'is_on_leave' => ['sometimes', 'boolean'],
            'trains_goalkeepers' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): CoachData
    {
        return new CoachData(
            name: trim((string) $this->validated('name')),
            phone: (string) $this->validated('phone'),
            titleAr: trim((string) $this->validated('title_ar')),
            titleEn: trim((string) $this->validated('title_en')),
            isOnLeave: $this->boolean('is_on_leave'),
            trainsGoalkeepers: $this->boolean('trains_goalkeepers'),
            createAccount: $this->boolean('create_account'),
            username: $this->filled('username') ? (string) $this->validated('username') : null,
            password: $this->filled('password') ? (string) $this->input('password') : null,
        );
    }
}
