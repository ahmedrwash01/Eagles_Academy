<form method="POST" action="{{ route('settings.academy.update') }}" class="space-y-4 rounded-xl border border-line bg-surface p-6">
  @csrf
  @method('PUT')
  <h2 class="text-lg font-bold text-content">{{ __('settings::messages.academy_card') }}</h2>

  <div class="grid gap-3 sm:grid-cols-2">
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.subscription_due_mode') }}</label>
      <select name="subscription_due_mode" class="h-10 w-full rounded-lg border border-line bg-surface px-3 text-sm">
        <option value="fixed_day" @selected(($values['subscription_due_mode'] ?? '') === 'fixed_day')>{{ __('settings::messages.fields.due_mode_fixed') }}</option>
        <option value="anniversary" @selected(($values['subscription_due_mode'] ?? '') === 'anniversary')>{{ __('settings::messages.fields.due_mode_anniversary') }}</option>
      </select>
    </div>
    @foreach ([
      'subscription_due_day' => 'number',
      'grace_days' => 'number',
      'auto_suspend_days' => 'number',
      'sibling_discount_percent' => 'number',
      'freeze_max_days' => 'number',
      'freezes_per_season' => 'number',
      'reminder_days_before' => 'number',
      'renewal_generate_days_before' => 'number',
      'week_starts_on' => 'number',
      'season_start_month' => 'number',
      'pitch_open_time' => 'time',
      'pitch_close_time' => 'time',
      'default_session_minutes' => 'number',
      'attendance_lookback_days' => 'number',
      'attendance_reminder_after_minutes' => 'number',
      'rating_deadline_day' => 'number',
      'training_reminder_hours_before' => 'number',
      'late_reminder_interval_days' => 'number',
      'activity_retention_months' => 'number',
      'proof_window_hours' => 'number',
      'proof_max_attempts' => 'number',
      'proof_review_sla_hours' => 'number',
      'proof_retention_months' => 'number',
    ] as $field => $type)
      <div>
        <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.'.$field) }}</label>
        <x-ui::input :type="$type" :name="$field" :value="$values[$field] ?? ''" required />
      </div>
    @endforeach
  </div>

  <div class="grid gap-2 sm:grid-cols-2">
    @foreach ([
      'remind_on_due_day' => ($values['remind_on_due_day'] ?? '0') === '1',
      'accept_cash_at_academy' => ($values['accept_cash_at_academy'] ?? '1') === '1',
      'activate_on_registration_approval' => ($values['activate_on_registration_approval'] ?? '1') === '1',
      'health_certificate_required' => ($values['health_certificate_required'] ?? '0') === '1',
      'ratings_publish_immediately' => ($values['ratings_publish_immediately'] ?? '0') === '1',
      'ratings_show_coach_note' => ($values['ratings_show_coach_note'] ?? '0') === '1',
      'push_enabled' => ($values['push_enabled'] ?? '0') === '1',
      'coach_can_publish_lineup' => ($values['coach_can_publish_lineup'] ?? '0') === '1',
      'notify_subscription_due' => $notifySubscriptionDue,
      'notify_absence' => $notifyAbsence,
    ] as $toggle => $checked)
      <label class="flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-xs">
        <input type="checkbox" name="{{ $toggle }}" value="1" @checked($checked) class="rounded" />
        <span>{{ __('settings::messages.fields.'.$toggle) }}</span>
      </label>
    @endforeach
  </div>

  <div class="flex justify-end">
    <x-ui::button type="submit">{{ __('settings::messages.save_academy') }}</x-ui::button>
  </div>
</form>
