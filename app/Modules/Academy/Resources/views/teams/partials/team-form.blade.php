@props([
  'team' => null,
  'coaches',
  'pitches',
  'competitions',
  'minAge',
  'maxAge',
])

@php
  $selectedCompetitions = collect(old('competitions', $team?->competitions->pluck('id')->all() ?? []))
    ->map(fn ($id) => (int) $id)
    ->all();
  if (session('created_competition_id')) {
    $selectedCompetitions[] = (int) session('created_competition_id');
  }
@endphp

<x-ui::card>
  <h2 class="mb-4 font-heading text-[17px] font-extrabold text-content">
    {{ __('academy::messages.teams.fields.details_section') }}
  </h2>

  <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <x-ui::field :label="__('academy::messages.teams.fields.name_ar')" name="name_ar">
      <x-ui::input name="name_ar" :value="old('name_ar', $team?->name_ar)" />
    </x-ui::field>

    <x-ui::field :label="__('academy::messages.teams.fields.name_en')" name="name_en">
      <x-ui::input name="name_en" dir="ltr" :value="old('name_en', $team?->name_en)" />
    </x-ui::field>
  </div>
  <p class="mt-1.5 text-[12px] text-content-muted">{{ __('academy::messages.teams.fields.name_hint') }}</p>

  <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
    <x-ui::field :label="__('academy::messages.teams.fields.coach')" name="coach_id">
      <x-ui::select name="coach_id">
        <option value="">{{ __('academy::messages.teams.fields.no_coach') }}</option>
        @foreach ($coaches as $coach)
          <option value="{{ $coach->id }}" @selected((int) old('coach_id', $team?->coach_id) === $coach->id)>
            {{ $coach->name }}
          </option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <x-ui::field :label="__('academy::messages.teams.fields.default_pitch')" name="default_pitch_id">
      <x-ui::select name="default_pitch_id">
        <option value="">{{ __('academy::messages.teams.fields.no_pitch') }}</option>
        @foreach ($pitches as $pitch)
          <option value="{{ $pitch->id }}" @selected((int) old('default_pitch_id', $team?->default_pitch_id) === $pitch->id)>
            {{ $pitch->name }}
          </option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <x-ui::field :label="__('academy::messages.teams.fields.birth_year')" name="birth_year">
      <x-ui::input type="number" name="birth_year" dir="ltr" :value="old('birth_year', $team?->birth_year)" placeholder="2015" />
    </x-ui::field>

    <div class="grid grid-cols-2 gap-3">
      <x-ui::field :label="__('academy::messages.teams.fields.age_min')" name="age_min" required>
        <x-ui::input type="number" name="age_min" dir="ltr" :min="$minAge" :max="$maxAge" :value="old('age_min', $team?->age_min ?? $minAge)" required />
      </x-ui::field>

      <x-ui::field :label="__('academy::messages.teams.fields.age_max')" name="age_max" required>
        <x-ui::input type="number" name="age_max" dir="ltr" :min="$minAge" :max="$maxAge" :value="old('age_max', $team?->age_max ?? $maxAge)" required />
      </x-ui::field>
    </div>
  </div>

  <div
    class="mt-6 border-t border-divider pt-5"
    x-data="{
      extra: [],
      addCompetition(comp) {
        if (!this.extra.some(c => c.id === comp.id)) this.extra.push(comp);
      }
    }"
    x-on:competition-created.window="addCompetition($event.detail)"
  >
    <div class="mb-3 flex items-center justify-between gap-3">
      <label class="text-[14px] font-semibold text-content">
        {{ __('academy::messages.teams.fields.competitions') }}
      </label>

      <button
        type="button"
        x-on:click="$dispatch('open-competition-modal')"
        class="text-[13px] font-semibold text-brand hover:underline"
      >
        {{ __('academy::messages.teams.fields.new_competition') }}
      </button>
    </div>

    <div class="flex flex-wrap gap-2">
      @foreach ($competitions as $competition)
        <label class="inline-flex items-center gap-2 rounded-control border border-line bg-surface-muted/60 px-3 py-1.5 text-[13.5px] text-content cursor-pointer">
          <input
            type="checkbox"
            name="competitions[]"
            value="{{ $competition->id }}"
            @checked(in_array($competition->id, $selectedCompetitions, true))
            class="size-4 rounded border-line text-brand focus:ring-brand"
          >
          <span>{{ $competition->name }}</span>
        </label>
      @endforeach

      <template x-for="comp in extra" :key="comp.id">
        <label class="inline-flex items-center gap-2 rounded-control border border-brand-border bg-brand-soft px-3 py-1.5 text-[13.5px] text-brand-deep cursor-pointer">
          <input type="checkbox" name="competitions[]" :value="comp.id" checked class="size-4 rounded border-line text-brand focus:ring-brand">
          <span x-text="comp.name"></span>
        </label>
      </template>
    </div>
  </div>
</x-ui::card>
