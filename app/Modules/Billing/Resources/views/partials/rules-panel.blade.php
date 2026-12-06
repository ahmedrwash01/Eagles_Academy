<form method="POST" action="{{ route('billing-rules.update') }}" class="rounded-2xl border border-line bg-surface p-6 space-y-5">
  @csrf
  @method('PUT')

  <div>
    <h2 class="text-base font-semibold text-content">{{ __('billing::messages.rules.title') }}</h2>
    <p class="mt-0.5 text-xs text-content-muted">{{ __('billing::messages.rules.notifications_hint') }}</p>
  </div>

  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('billing::messages.rules.due_mode') }}</label>
      <select name="subscription_due_mode" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
        <option value="fixed_day" @selected(old('subscription_due_mode', $rules->dueMode) === 'fixed_day')>{{ __('billing::messages.rules.due_mode_fixed') }}</option>
        <option value="registration_date" @selected(old('subscription_due_mode', $rules->dueMode) === 'registration_date')>{{ __('billing::messages.rules.due_mode_registration') }}</option>
      </select>
      <p class="mt-1 text-[11px] text-content-hint">{{ __('billing::messages.rules.due_mode_help') }}</p>
    </div>

    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('billing::messages.rules.due_day') }}</label>
      <input type="number" min="1" max="28" name="subscription_due_day" value="{{ old('subscription_due_day', $rules->dueDay) }}" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
      <p class="mt-1 text-[11px] text-content-hint">{{ __('billing::messages.rules.due_day_help') }}</p>
    </div>

    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('billing::messages.rules.grace_days') }}</label>
      <input type="number" min="0" max="30" name="grace_days" value="{{ old('grace_days', $rules->graceDays) }}" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
      <p class="mt-1 text-[11px] text-content-hint">{{ __('billing::messages.rules.grace_days_help') }}</p>
    </div>

    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('billing::messages.rules.auto_suspend_days') }}</label>
      <input type="number" min="1" max="180" name="auto_suspend_days" value="{{ old('auto_suspend_days', $rules->autoSuspendDays) }}" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
      <p class="mt-1 text-[11px] text-content-hint">{{ __('billing::messages.rules.auto_suspend_help') }}</p>
    </div>

    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('billing::messages.rules.sibling_discount') }}</label>
      <input type="number" min="0" max="100" name="sibling_discount_percent" value="{{ old('sibling_discount_percent', $rules->siblingDiscountPercent) }}" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
      <p class="mt-1 text-[11px] text-content-hint">{{ __('billing::messages.rules.sibling_discount_help') }}</p>
    </div>

    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('billing::messages.rules.freeze_max_days') }}</label>
      <input type="number" min="1" max="90" name="freeze_max_days" value="{{ old('freeze_max_days', $rules->freezeMaxDays) }}" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
      <p class="mt-1 text-[11px] text-content-hint">{{ __('billing::messages.rules.freeze_max_help') }}</p>
    </div>

    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('billing::messages.rules.freezes_per_season') }}</label>
      <input type="number" min="0" max="5" name="freezes_per_season" value="{{ old('freezes_per_season', $rules->freezesPerSeason) }}" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
      <p class="mt-1 text-[11px] text-content-hint">{{ __('billing::messages.rules.freezes_per_season_help') }}</p>
    </div>

    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('billing::messages.rules.reminder_days_before') }}</label>
      <input type="number" min="0" max="14" name="reminder_days_before" value="{{ old('reminder_days_before', $rules->reminderDaysBefore) }}" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
      <p class="mt-1 text-[11px] text-content-hint">{{ __('billing::messages.rules.reminder_days_help') }}</p>
    </div>
  </div>

  <label class="inline-flex items-center gap-2 text-xs font-medium text-content-secondary">
    <input type="checkbox" name="remind_on_due_day" value="1" @checked(old('remind_on_due_day', $rules->remindOnDueDay))>
    <span>{{ __('billing::messages.rules.remind_on_due_day') }}</span>
  </label>

  <div class="flex justify-end">
    <x-ui::button type="submit" variant="primary">{{ __('billing::messages.rules.save') }}</x-ui::button>
  </div>
</form>
