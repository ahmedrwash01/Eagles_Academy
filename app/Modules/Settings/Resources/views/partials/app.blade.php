<form method="POST" action="{{ route('settings.app.update') }}" enctype="multipart/form-data" class="space-y-4 rounded-xl border border-line bg-surface p-6">
  @csrf
  @method('PUT')
  <h2 class="text-lg font-bold text-content">{{ __('settings::messages.app_card') }}</h2>

  <div class="grid gap-3 sm:grid-cols-2">
    <div class="sm:col-span-2">
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.splash_image') }}</label>
      <input type="file" name="splash_image" accept="image/*" class="block w-full text-xs text-content-secondary" />
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.splash_sentence_ar') }}</label>
      <x-ui::input name="splash_sentence_ar" :value="$values['splash_sentence_ar'] ?? ''" />
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.splash_sentence_en') }}</label>
      <x-ui::input name="splash_sentence_en" :value="$values['splash_sentence_en'] ?? ''" />
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.registration_min_age') }}</label>
      <x-ui::input type="number" name="registration_min_age" :value="$values['registration_min_age'] ?? '4'" min="1" max="99" required />
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.registration_max_age') }}</label>
      <x-ui::input type="number" name="registration_max_age" :value="$values['registration_max_age'] ?? '17'" min="1" max="99" required />
    </div>
    <div class="sm:col-span-2">
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.kit_sizes') }}</label>
      <x-ui::input name="kit_sizes" :value="$values['kit_sizes'] ?? ''" dir="ltr" required />
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.app_default_locale') }}</label>
      <select name="app_default_locale" class="h-10 w-full rounded-lg border border-line bg-surface px-3 text-sm">
        <option value="ar" @selected(($values['app_default_locale'] ?? 'ar') === 'ar')>العربية</option>
        <option value="en" @selected(($values['app_default_locale'] ?? 'ar') === 'en')>English</option>
      </select>
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.min_app_version') }}</label>
      <x-ui::input name="min_app_version" :value="$values['min_app_version'] ?? '1.0.0'" dir="ltr" required />
    </div>
  </div>

  <label class="flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-xs">
    <input type="checkbox" name="maintenance_enabled" value="1" @checked(($values['maintenance_enabled'] ?? '0') === '1') class="rounded" />
    <span>{{ __('settings::messages.fields.maintenance_enabled') }}</span>
  </label>

  <div class="grid gap-3 sm:grid-cols-2">
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.maintenance_message_ar') }}</label>
      <x-ui::input name="maintenance_message_ar" :value="$values['maintenance_message_ar'] ?? ''" />
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.maintenance_message_en') }}</label>
      <x-ui::input name="maintenance_message_en" :value="$values['maintenance_message_en'] ?? ''" />
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.about_app_ar') }}</label>
      <textarea name="about_app_ar" rows="2" class="w-full rounded-lg border border-line bg-surface p-2 text-sm">{{ $values['about_app_ar'] ?? '' }}</textarea>
    </div>
    <div>
      <label class="mb-1 block text-xs font-medium text-content-secondary">{{ __('settings::messages.fields.about_app_en') }}</label>
      <textarea name="about_app_en" rows="2" class="w-full rounded-lg border border-line bg-surface p-2 text-sm">{{ $values['about_app_en'] ?? '' }}</textarea>
    </div>
  </div>

  <div class="flex justify-end">
    <x-ui::button type="submit">{{ __('settings::messages.save_app') }}</x-ui::button>
  </div>
</form>
