@use('App\Modules\Shared\Support\Format')

<x-layout::app :title="__('training::messages.title')">
  <x-ui::page-header
    :title="__('training::messages.title')"
    :subtitle="__('training::messages.subtitle', [
      'from' => Format::date($week->start, 'l j F'),
      'to' => Format::date($week->end, 'l j F'),
    ])"
  >
    <x-slot:actions>
      <x-ui::button tag="a" :href="route('pitches.create')" variant="outline">
        <x-lucide-plus class="size-4" />
        <span>{{ __('training::messages.add_pitch') }}</span>
      </x-ui::button>

      <x-ui::button tag="a" :href="route('schedule.matches.create')" variant="outline">
        <x-lucide-plus class="size-4" />
        <span>{{ __('training::messages.matches.create_title') }}</span>
      </x-ui::button>

      <x-ui::button tag="a" :href="route('schedule.sessions.create')" variant="primary">
        <x-lucide-plus class="size-4" />
        <span>{{ __('training::messages.add_session') }}</span>
      </x-ui::button>
    </x-slot:actions>
  </x-ui::page-header>

  @if (session('status'))
    <div class="mb-4"><x-ui::alert variant="success">{{ session('status') }}</x-ui::alert></div>
  @endif

  <details class="mb-4 rounded-xl border border-line bg-surface p-3 text-xs">
    <summary class="cursor-pointer font-semibold text-content-secondary">{{ __('training::messages.bulk_cancel_title') }}</summary>
    <form method="POST" action="{{ route('schedule.sessions.bulk-cancel') }}" class="mt-3 flex flex-wrap items-end gap-2">
      @csrf
      <div>
        <label class="block text-[11px] text-content-muted">{{ __('training::messages.bulk_from') }}</label>
        <input type="date" name="from" value="{{ now()->toDateString() }}" required class="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-content" />
      </div>
      <div>
        <label class="block text-[11px] text-content-muted">{{ __('training::messages.bulk_to') }}</label>
        <input type="date" name="to" value="{{ now()->toDateString() }}" required class="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-content" />
      </div>
      <div>
        <label class="block text-[11px] text-content-muted">{{ __('training::messages.all_pitches') }}</label>
        <select name="pitch_id" class="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-content">
          <option value="">{{ __('training::messages.all_pitches') }}</option>
          @foreach ($pitches as $pitch)
            <option value="{{ $pitch->id }}">{{ $pitch->name }}</option>
          @endforeach
        </select>
      </div>
      <x-ui::button type="submit" size="sm" variant="danger-outline">{{ __('training::messages.bulk_cancel_submit') }}</x-ui::button>
    </form>
  </details>

  <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="inline-flex flex-wrap items-center gap-1 rounded-control border border-line bg-surface-muted p-1">
      <a
        href="{{ route('schedule.index', ['week' => $week->start->toDateString()]) }}"
        @class([
          'rounded-control px-3 py-1.5 text-[13px] font-semibold transition',
          'bg-segment-thumb text-content shadow-xs' => $selectedPitchId === null,
          'text-content-muted hover:text-content' => $selectedPitchId !== null,
        ])
      >
        {{ __('training::messages.all_pitches') }}
      </a>
      @foreach ($pitches as $pitch)
        <a
          href="{{ route('schedule.index', ['week' => $week->start->toDateString(), 'pitch' => $pitch->id]) }}"
          @class([
            'rounded-control px-3 py-1.5 text-[13px] font-semibold transition',
            'bg-segment-thumb text-content shadow-xs' => $selectedPitchId === $pitch->id,
            'text-content-muted hover:text-content' => $selectedPitchId !== $pitch->id,
          ])
        >
          {{ $pitch->name }}
        </a>
      @endforeach
    </div>

    <div class="inline-flex items-center gap-1.5">
      <x-ui::button tag="a" :href="route('schedule.index', array_filter(['week' => $prevWeek, 'pitch' => $selectedPitchId]))" variant="outline" size="sm">
        <x-lucide-chevron-left class="size-4 rtl-flip" />
        <span>{{ __('training::messages.prev_week') }}</span>
      </x-ui::button>

      <x-ui::button tag="a" :href="route('schedule.index', array_filter(['pitch' => $selectedPitchId]))" variant="outline" size="sm">
        {{ __('training::messages.today') }}
      </x-ui::button>

      <x-ui::button tag="a" :href="route('schedule.index', array_filter(['week' => $nextWeek, 'pitch' => $selectedPitchId]))" variant="outline" size="sm">
        <span>{{ __('training::messages.next_week') }}</span>
        <x-lucide-chevron-right class="size-4 rtl-flip" />
      </x-ui::button>
    </div>
  </div>

  @include('training::schedule.partials.week-grid', ['days' => $days])

  <div class="mt-4 flex flex-wrap items-center gap-4 text-[12.5px] text-content-muted">
    <span class="inline-flex items-center gap-1.5">
      <span class="size-3 rounded-xs bg-ink"></span>
      <span>{{ __('training::messages.entry_kinds.training') }}</span>
    </span>
    <span class="inline-flex items-center gap-1.5">
      <span class="size-3 rounded-xs bg-brand"></span>
      <span>{{ __('training::messages.entry_kinds.match') }}</span>
    </span>
    <span class="inline-flex items-center gap-1.5">
      <span class="size-3 rounded-xs border border-line-strong bg-surface"></span>
      <span>{{ __('training::messages.entry_kinds.private') }}</span>
    </span>
  </div>

  @include('training::schedule.partials.pitch-cards', ['pitches' => $pitches, 'occupancy' => $occupancy])
</x-layout::app>
