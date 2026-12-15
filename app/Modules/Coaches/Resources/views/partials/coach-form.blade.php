@props(['coach' => null])

<div class="space-y-6">
  <x-ui::card>
    <h2 class="mb-4 font-heading text-[17px] font-extrabold text-content">
      {{ __('coaches::messages.sections.coach_details') }}
    </h2>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
      <x-ui::field :label="__('coaches::messages.fields.name')" name="name" required>
        <x-ui::input name="name" :value="old('name', $coach?->name)" required />
      </x-ui::field>

      <x-ui::field :label="__('coaches::messages.fields.phone')" name="phone" required>
        <x-ui::input name="phone" dir="ltr" :value="old('phone', $coach?->phone)" required placeholder="01012345678" />
      </x-ui::field>

      <x-ui::field :label="__('coaches::messages.fields.title_ar')" name="title_ar" required>
        <x-ui::input name="title_ar" :value="old('title_ar', $coach?->title_ar)" required />
      </x-ui::field>

      <x-ui::field :label="__('coaches::messages.fields.title_en')" name="title_en" required>
        <x-ui::input name="title_en" dir="ltr" :value="old('title_en', $coach?->title_en)" required />
      </x-ui::field>
    </div>

    <div class="mt-4 pt-4 border-t border-divider flex flex-wrap gap-6">
      <label class="inline-flex items-center gap-2.5 text-[14px] font-medium text-content cursor-pointer">
        <input type="hidden" name="trains_goalkeepers" value="0">
        <input
          type="checkbox"
          name="trains_goalkeepers"
          value="1"
          @checked(old('trains_goalkeepers', $coach?->trains_goalkeepers ?? false))
          class="size-4 rounded border-line text-brand focus:ring-brand"
        >
        <span>{{ __('coaches::messages.fields.trains_goalkeepers') }}</span>
      </label>

      @if ($coach !== null)
        <label class="inline-flex items-center gap-2.5 text-[14px] font-medium text-content cursor-pointer">
          <input type="hidden" name="is_on_leave" value="0">
          <input
            type="checkbox"
            name="is_on_leave"
            value="1"
            @checked(old('is_on_leave', $coach->is_on_leave))
            class="size-4 rounded border-line text-brand focus:ring-brand"
          >
          <span>{{ __('coaches::messages.fields.is_on_leave') }}</span>
        </label>
      @endif
    </div>
  </x-ui::card>

  @if ($coach === null)
    <x-ui::card x-data="{ enabled: {{ old('create_account') ? 'true' : 'false' }} }">
      <h2 class="mb-3 font-heading text-[17px] font-extrabold text-content">
        {{ __('coaches::messages.sections.account_access') }}
      </h2>

      <label class="inline-flex items-center gap-2.5 text-[14px] font-medium text-content cursor-pointer">
        <input type="hidden" name="create_account" value="0">
        <input
          type="checkbox"
          name="create_account"
          value="1"
          x-model="enabled"
          class="size-4 rounded border-line text-brand focus:ring-brand"
        >
        <span>{{ __('coaches::messages.fields.create_account') }}</span>
      </label>

      <div x-show="enabled" x-cloak class="mt-4 max-w-md space-y-3">
        <div>
          <x-ui::field :label="__('coaches::messages.fields.username')" name="username">
            <x-ui::input name="username" dir="ltr" :value="old('username')" placeholder="coach.name" />
          </x-ui::field>
          <p class="mt-1 text-[12px] text-content-muted">{{ __('coaches::messages.fields.username_hint') }}</p>
        </div>

        <div x-data="{ showPassword: false }">
          <x-ui::field :label="app()->getLocale() === 'ar' ? 'كلمة المرور' : 'Password'" name="password">
            <div class="relative" dir="ltr">
              <x-ui::input
                x-bind:type="showPassword ? 'text' : 'password'"
                name="password"
                autocomplete="new-password"
                placeholder="••••••••"
                style="padding-right: 2.75rem;"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                style="right: 0; left: auto;"
                class="absolute inset-y-0 flex items-center px-3 text-content-muted hover:text-content transition-colors cursor-pointer"
                :aria-label="showPassword ? '{{ app()->getLocale() === 'ar' ? 'إخفاء كلمة المرور' : 'Hide password' }}' : '{{ app()->getLocale() === 'ar' ? 'إظهار كلمة المرور' : 'Show password' }}'"
              >
                <svg x-show="!showPassword" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <svg x-show="showPassword" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                </svg>
              </button>
            </div>
          </x-ui::field>
          <p class="mt-1 text-[12px] text-content-muted">
            {{ app()->getLocale() === 'ar' ? 'اختياري (6 أحرف على الأقل) — إذا تركته فارغاً سيتم توليد كلمة مرور مؤقتة تلقائياً.' : 'Optional (min 6 chars) — leave blank to auto-generate a temporary password.' }}
          </p>
        </div>
      </div>
    </x-ui::card>
  @endif
</div>
