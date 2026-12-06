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

      <div x-show="enabled" x-cloak class="mt-4 max-w-md space-y-2">
        <x-ui::field :label="__('coaches::messages.fields.username')" name="username">
          <x-ui::input name="username" dir="ltr" :value="old('username')" placeholder="coach.name" />
        </x-ui::field>
        <p class="text-[12px] text-content-muted">{{ __('coaches::messages.fields.username_hint') }}</p>
      </div>
    </x-ui::card>
  @endif
</div>
