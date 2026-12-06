@use('App\Modules\Shared\Support\Format')

<x-layout::app :title="__('ratings::messages.edit_title', ['name' => $player->name, 'period' => Format::date($period, 'F Y')])">
  <x-ui::page-header :title="__('ratings::messages.edit_title', ['name' => $player->name, 'period' => Format::date($period, 'F Y')])">
    <x-slot:breadcrumb>
      <a href="{{ route('attendance.index', ['month' => $period->format('Y-m')]) }}" class="hover:text-content">{{ __('attendance::messages.title') }}</a>
      <span class="mx-1">/</span>
      <span>{{ $player->name }}</span>
    </x-slot:breadcrumb>
  </x-ui::page-header>

  <form method="POST" action="{{ route('ratings.update', $player) }}" class="max-w-2xl space-y-6">
    @csrf
    @method('PUT')
    <input type="hidden" name="period" value="{{ $period->format('Y-m') }}">

    <x-ui::card class="space-y-5">
      @foreach ($criteria as $criterion)
        @php($val = old("scores.{$criterion->id}", $existingScores[$criterion->id] ?? (int) ceil(($criterion->min_score + $criterion->max_score) / 2)))
        <div x-data="{ value: {{ (int) $val }} }" class="space-y-1.5">
          <div class="flex items-center justify-between text-[14px]">
            <label for="criterion-{{ $criterion->id }}" class="font-semibold text-content">{{ $criterion->name }}</label>
            <span class="font-heading text-[16px] font-extrabold text-brand" x-text="value + ' / {{ $criterion->max_score }}'"></span>
          </div>
          <input
            id="criterion-{{ $criterion->id }}"
            type="range"
            name="scores[{{ $criterion->id }}]"
            min="{{ $criterion->min_score }}"
            max="{{ $criterion->max_score }}"
            x-model="value"
            class="w-full accent-brand"
          >
        </div>
      @endforeach

      <x-ui::field :label="__('ratings::messages.fields.note')" name="note">
        <x-ui::textarea name="note" rows="3">{{ old('note', $rating?->note) }}</x-ui::textarea>
      </x-ui::field>
    </x-ui::card>

    <div class="flex justify-end gap-2.5">
      <x-ui::button tag="a" :href="route('attendance.index', ['month' => $period->format('Y-m')])" variant="secondary">{{ __('shared::ui.cancel') }}</x-ui::button>
      <x-ui::button type="submit" variant="primary">{{ __('ratings::messages.fields.save') }}</x-ui::button>
    </div>
  </form>
</x-layout::app>
