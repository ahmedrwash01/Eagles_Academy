<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
  <div class="rounded-2xl border border-line bg-surface p-5">
    <div class="text-xs font-medium text-content-muted">{{ __('private-bookings::messages.stats.pending') }}</div>
    <div class="mt-2 text-2xl font-bold text-content">{{ $stats['pendingCount'] }}</div>
    <div class="mt-1 text-xs text-content-muted">
      @if ($stats['latestPendingAt'])
        {{ __('private-bookings::messages.stats.latest_request', ['time' => $stats['latestPendingAt']->diffForHumans()]) }}
      @else
        {{ __('private-bookings::messages.stats.no_pending') }}
      @endif
    </div>
  </div>

  <div class="rounded-2xl border border-line bg-surface p-5">
    <div class="text-xs font-medium text-content-muted">{{ __('private-bookings::messages.stats.week_sessions') }}</div>
    <div class="mt-2 text-2xl font-bold text-content">{{ $stats['weekTotal'] }}</div>
    <div class="mt-1 text-xs text-content-muted">
      {{ __('private-bookings::messages.stats.week_split', ['in_pitch' => $stats['weekInPitch'], 'outside' => $stats['weekOutside']]) }}
    </div>
  </div>

  <div class="rounded-2xl border border-line bg-surface p-5">
    <div class="text-xs font-medium text-content-muted">{{ __('private-bookings::messages.stats.remaining') }}</div>
    <div class="mt-2 text-2xl font-bold text-content">{{ $stats['remainingSessions'] }}</div>
    <div class="mt-1 text-xs text-content-muted">
      {{ __('private-bookings::messages.stats.active_packages', ['count' => $stats['activePackagesCount']]) }}
    </div>
  </div>

  <div class="rounded-2xl border border-line bg-surface p-5">
    <div class="text-xs font-medium text-content-muted">{{ __('private-bookings::messages.stats.month_revenue') }}</div>
    <div class="mt-2 text-2xl font-bold text-content">
      {{ number_format($stats['monthRevenue'], 0) }}
      <span class="text-sm font-medium text-content-muted">{{ __('private-bookings::messages.stats.currency') }}</span>
    </div>
    <div class="mt-1 text-xs text-content-muted">{{ now()->translatedFormat('F Y') }}</div>
  </div>
</div>
