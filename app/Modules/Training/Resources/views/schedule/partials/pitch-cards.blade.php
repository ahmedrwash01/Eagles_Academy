@use('App\Modules\Shared\Support\Format')
@props(['pitches', 'occupancy'])

<div class="mt-8 space-y-4">
  <x-ui::section-title :title="__('training::messages.pitches_heading')" />

  @if ($pitches->isEmpty())
    <x-ui::empty-state
      icon="map-pin"
      :title="__('training::messages.empty_pitches_title')"
      :description="__('training::messages.empty_pitches_description')"
    >
      <x-slot:actions>
        <x-ui::button tag="a" :href="route('pitches.create')" variant="primary">
          {{ __('training::messages.add_pitch') }}
        </x-ui::button>
      </x-slot:actions>
    </x-ui::empty-state>
  @else
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
      @foreach ($pitches as $pitch)
        @php($stat = $occupancy[$pitch->id] ?? ['percent' => 0, 'bookedMinutes' => 0])
        <x-ui::card class="flex flex-col gap-3">
          <div class="flex items-start justify-between gap-2">
            <div>
              <h3 class="font-heading text-[16px] font-extrabold text-content">{{ $pitch->name }}</h3>
              <p class="mt-0.5 text-[12.5px] text-content-muted">
                @if ($pitch->is_owned)
                  {{ $pitch->has_lighting ? __('training::messages.pitches.owned_lighting') : __('training::messages.pitches.owned_no_lighting') }}
                @else
                  {{ __('training::messages.pitches.rented_rate', ['rate' => Format::number((float) ($pitch->hourly_rent ?? 0))]) }}
                @endif
              </p>
            </div>

            <x-ui::badge variant="neutral">
              {{ __($pitch->surface->labelKey()) }} · {{ $pitch->size->label() }}
            </x-ui::badge>
          </div>

          <div class="space-y-1.5">
            <div class="flex items-center justify-between text-[12px]">
              <span class="text-content-muted">{{ __('training::messages.pitches.occupancy_label') }}</span>
              <span class="font-semibold text-content">{{ $stat['percent'] }}%</span>
            </div>
            <x-ui::progress-bar :value="$stat['percent']" />
          </div>

          <div class="flex justify-end border-t border-divider pt-2.5">
            <a href="{{ route('pitches.edit', $pitch) }}" class="text-[13px] font-semibold text-brand hover:underline">
              {{ __('training::messages.pitches.edit') }}
            </a>
          </div>
        </x-ui::card>
      @endforeach
    </div>
  @endif
</div>
