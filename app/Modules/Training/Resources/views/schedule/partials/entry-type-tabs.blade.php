@props(['active' => 'session', 'date' => now()->toDateString()])

<div class="mb-6 inline-flex items-center gap-1 rounded-control border border-line bg-surface-muted p-1">
  <a
    href="{{ route('schedule.sessions.create', ['date' => $date]) }}"
    @class([
      'rounded-control px-4 py-2 text-[13.5px] font-semibold transition',
      'bg-segment-thumb text-content shadow-xs' => $active === 'session',
      'text-content-muted hover:text-content' => $active !== 'session',
    ])
  >
    {{ __('training::messages.tab_session') }}
  </a>

  <a
    href="{{ route('schedule.matches.create', ['date' => $date]) }}"
    @class([
      'rounded-control px-4 py-2 text-[13.5px] font-semibold transition',
      'bg-segment-thumb text-content shadow-xs' => $active === 'match',
      'text-content-muted hover:text-content' => $active !== 'match',
    ])
  >
    {{ __('training::messages.tab_match') }}
  </a>
</div>
