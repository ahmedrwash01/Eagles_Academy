@props(['ratingProgress', 'period'])

<x-ui::card>
  <x-slot:header>
    <x-ui::section-title :title="__('ratings::messages.progress.title')" />
  </x-slot:header>

  @if ($ratingProgress['coaches']->isEmpty())
    <p class="py-6 text-center text-[13px] text-content-muted">{{ __('ratings::messages.progress.empty') }}</p>
  @else
    <div class="space-y-4">
      @foreach ($ratingProgress['coaches'] as $row)
        @php($coach = $row['coach'])
        <div class="space-y-1.5">
          <div class="flex items-center justify-between gap-2 text-[13.5px]">
            <span class="font-semibold text-content">{{ $coach->name }}</span>

            <div class="flex items-center gap-2">
              <span class="text-[12.5px] font-semibold text-content-muted">{{ $row['rated'] }} / {{ $row['expected'] }}</span>
              @if ($row['complete'])
                <a
                  href="{{ route('attendance.index', ['month' => $period->format('Y-m'), 'coach' => $coach->id]) }}"
                  class="text-[12.5px] font-semibold text-brand hover:underline"
                >
                  {{ __('ratings::messages.progress.view') }}
                </a>
              @else
                <form method="POST" action="{{ route('ratings.remind', $coach) }}">
                  @csrf
                  <input type="hidden" name="period" value="{{ $period->format('Y-m') }}">
                  <button type="submit" class="text-[12.5px] font-semibold text-brand hover:underline">
                    {{ __('ratings::messages.progress.remind') }}
                  </button>
                </form>
              @endif
            </div>
          </div>

          <x-ui::progress-bar :value="$row['percent']" />
        </div>
      @endforeach
    </div>
  @endif
</x-ui::card>
