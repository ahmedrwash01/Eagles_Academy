<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateAcademySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'subscription_due_mode' => ['required', 'in:fixed_day,anniversary'],
            'subscription_due_day' => ['required', 'integer', 'between:1,28'],
            'grace_days' => ['required', 'integer', 'between:0,60'],
            'auto_suspend_days' => ['required', 'integer', 'between:1,90'],
            'sibling_discount_percent' => ['required', 'integer', 'between:0,100'],
            'freeze_max_days' => ['required', 'integer', 'between:1,180'],
            'freezes_per_season' => ['required', 'integer', 'between:0,10'],
            'reminder_days_before' => ['required', 'integer', 'between:0,30'],
            'renewal_generate_days_before' => ['required', 'integer', 'between:1,30'],
            'remind_on_due_day' => ['nullable', 'boolean'],
            'health_certificate_required' => ['nullable', 'boolean'],
            'accept_cash_at_academy' => ['nullable', 'boolean'],
            'proof_window_hours' => ['sometimes', 'integer', 'between:1,336'],
            'proof_max_attempts' => ['sometimes', 'integer', 'between:1,10'],
            'proof_review_sla_hours' => ['sometimes', 'integer', 'between:1,168'],
            'activate_on_registration_approval' => ['nullable', 'boolean'],
            'proof_retention_months' => ['sometimes', 'integer', 'between:1,120'],
            'week_starts_on' => ['required', 'integer', 'between:0,6'],
            'season_start_month' => ['required', 'integer', 'between:1,12'],
            'pitch_open_time' => ['required', 'date_format:H:i'],
            'pitch_close_time' => ['required', 'date_format:H:i'],
            'default_session_minutes' => ['required', 'integer', 'between:30,240'],
            'attendance_lookback_days' => ['required', 'integer', 'between:1,60'],
            'attendance_reminder_after_minutes' => ['required', 'integer', 'between:5,720'],
            'rating_deadline_day' => ['required', 'integer', 'between:1,28'],
            'ratings_publish_immediately' => ['nullable', 'boolean'],
            'ratings_show_coach_note' => ['nullable', 'boolean'],
            'training_reminder_hours_before' => ['required', 'integer', 'between:1,48'],
            'late_reminder_interval_days' => ['required', 'integer', 'between:1,30'],
            'push_enabled' => ['nullable', 'boolean'],
            'coach_can_publish_lineup' => ['nullable', 'boolean'],
            'notify_subscription_due' => ['nullable', 'boolean'],
            'notify_absence' => ['nullable', 'boolean'],
            'activity_retention_months' => ['required', 'integer', 'between:1,60'],
        ];
    }
}
