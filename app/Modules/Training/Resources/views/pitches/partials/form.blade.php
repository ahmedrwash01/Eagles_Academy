@use('App\Modules\Training\Enums\PitchFormat')
@use('App\Modules\Training\Enums\PitchSurface')
@props(['pitch' => null])

@php($isOwned = old('is_owned', $pitch?->is_owned ?? true))

<x-ui::card x-data="{ isOwned: {{ $isOwned ? 'true' : 'false' }} }">
  <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <x-ui::field :label="__('training::messages.pitches.fields.name_ar')" name="name_ar" required>
      <x-ui::input name="name_ar" :value="old('name_ar', $pitch?->name_ar)" required />
    </x-ui::field>

    <x-ui::field :label="__('training::messages.pitches.fields.name_en')" name="name_en" required>
      <x-ui::input name="name_en" dir="ltr" :value="old('name_en', $pitch?->name_en)" required />
    </x-ui::field>

    <x-ui::field :label="__('training::messages.pitches.fields.surface')" name="surface" required>
      <x-ui::select name="surface" required>
        @foreach (PitchSurface::cases() as $surface)
          <option value="{{ $surface->value }}" @selected(old('surface', $pitch?->surface->value) === $surface->value)>
            {{ __($surface->labelKey()) }}
          </option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <x-ui::field :label="__('training::messages.pitches.fields.size')" name="size" required>
      <x-ui::select name="size" required>
        @foreach (PitchFormat::cases() as $format)
          <option value="{{ $format->value }}" @selected(old('size', $pitch?->size->value) === $format->value)>
            {{ $format->label() }}
          </option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <x-ui::field :label="__('training::messages.pitches.fields.ownership')" name="is_owned" required>
      <x-ui::select name="is_owned" x-on:change="isOwned = $event.target.value === '1'">
        <option value="1" @selected((bool) $isOwned)>{{ __('training::messages.pitches.fields.owned') }}</option>
        <option value="0" @selected(! (bool) $isOwned)>{{ __('training::messages.pitches.fields.rented') }}</option>
      </x-ui::select>
    </x-ui::field>

    <div x-show="!isOwned" x-cloak>
      <x-ui::field :label="__('training::messages.pitches.fields.hourly_rent')" name="hourly_rent">
        <x-ui::input type="number" step="0.01" name="hourly_rent" dir="ltr" :value="old('hourly_rent', $pitch?->hourly_rent)" />
      </x-ui::field>
    </div>
  </div>

  <div class="mt-4 border-t border-divider pt-4">
    <label class="inline-flex items-center gap-2.5 text-[14px] font-medium text-content cursor-pointer">
      <input type="hidden" name="has_lighting" value="0">
      <input type="checkbox" name="has_lighting" value="1" @checked(old('has_lighting', $pitch?->has_lighting ?? false)) class="size-4 rounded border-line text-brand focus:ring-brand">
      <span>{{ __('training::messages.pitches.fields.has_lighting') }}</span>
    </label>
  </div>
</x-ui::card>
