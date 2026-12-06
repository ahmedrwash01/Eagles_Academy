<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
  <div class="rounded-2xl border border-line bg-surface p-5">
    <div class="text-xs font-medium text-content-muted">{{ __('billing::messages.stats.paid_this_month') }}</div>
    <div class="mt-2 text-2xl font-bold text-content">{{ $stats['paidCount'] }}</div>
    <div class="mt-1 text-xs text-content-muted">
      {{ __('billing::messages.stats.of_active', ['paid' => $stats['paidCount'], 'active' => $stats['activePlayersCount']]) }}
    </div>
  </div>

  <div class="rounded-2xl border border-brand-border bg-brand-soft p-5">
    <div class="text-xs font-medium text-brand-deep">{{ __('billing::messages.stats.late_title') }}</div>
    <div class="mt-2 text-2xl font-bold text-brand-deep">{{ $stats['lateCount'] }}</div>
    <div class="mt-1 text-xs text-brand-deep/80">
      {{ __('billing::messages.stats.late_due', ['amount' => number_format((float) $stats['lateAmount'], 0)]) }}
    </div>
  </div>

  <div class="rounded-2xl border border-line bg-surface p-5">
    <div class="text-xs font-medium text-content-muted">{{ __('billing::messages.stats.awaiting_title') }}</div>
    <div class="mt-2 text-2xl font-bold text-content">{{ $stats['awaitingCount'] }}</div>
    <div class="mt-1 text-xs text-content-muted">{{ __('billing::messages.stats.awaiting_sub') }}</div>
  </div>

  <div class="rounded-2xl border border-line bg-surface p-5">
    <div class="text-xs font-medium text-content-muted">{{ __('billing::messages.stats.frozen_title') }}</div>
    <div class="mt-2 text-2xl font-bold text-content">{{ $stats['frozenCount'] }}</div>
    <div class="mt-1 text-xs text-content-muted">
      @if ($stats['frozenReasons'] !== [])
        {{ collect($stats['frozenReasons'])->map(fn ($c, $r) => __("billing::messages.freeze_reasons.{$r}").": {$c}")->implode(' - ') }}
      @else
        {{ __('billing::messages.stats.no_frozen') }}
      @endif
    </div>
  </div>

  <div class="rounded-2xl bg-ink border border-ink-border p-5 text-on-ink">
    <div class="text-xs font-medium text-on-ink-soft">{{ __('billing::messages.stats.month_revenue') }}</div>
    <div class="mt-2 text-2xl font-bold">
      {{ number_format($stats['monthRevenue'], 0) }}
      <span class="text-sm font-medium text-on-ink-soft">{{ __('billing::messages.stats.currency') }}</span>
    </div>
    <div class="mt-1 text-xs text-content-hint">{{ now()->translatedFormat('F Y') }}</div>
  </div>
</div>
