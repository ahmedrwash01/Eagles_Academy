<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
  <div class="rounded-2xl border border-line bg-surface p-5">
    <div class="text-xs font-medium text-content-muted">{{ __('finance::messages.tiles.revenue') }}</div>
    <div class="mt-2 text-2xl font-bold text-content tabular-nums">{{ number_format($totals['revenue'], 0) }} <span class="text-xs font-medium text-content-muted">{{ __('finance::messages.currency') }}</span></div>
    @if ($totals['revenueDelta'] !== null)
      <div class="mt-1 text-xs text-content-muted">{{ __('finance::messages.tiles.vs_prev', ['delta' => $totals['revenueDelta'], 'label' => $range->comparisonLabel]) }}</div>
    @endif
  </div>

  <div class="rounded-2xl border border-line bg-surface p-5">
    <div class="text-xs font-medium text-content-muted">{{ __('finance::messages.tiles.expenses') }}</div>
    <div class="mt-2 text-2xl font-bold text-content tabular-nums">{{ number_format($totals['expenses'], 0) }} <span class="text-xs font-medium text-content-muted">{{ __('finance::messages.currency') }}</span></div>
    @if ($totals['expensesDelta'] !== null)
      <div class="mt-1 text-xs text-content-muted">{{ __('finance::messages.tiles.vs_prev', ['delta' => $totals['expensesDelta'], 'label' => $range->comparisonLabel]) }}</div>
    @endif
  </div>

  <div class="rounded-2xl bg-ink border border-ink-border p-5 text-on-ink">
    <div class="text-xs font-medium text-on-ink-soft">{{ __('finance::messages.tiles.net') }}</div>
    <div class="mt-2 text-2xl font-bold tabular-nums">{{ number_format($totals['net'], 0) }} <span class="text-xs font-medium text-on-ink-soft">{{ __('finance::messages.currency') }}</span></div>
    @if ($totals['margin'] !== null)
      <div class="mt-1 text-xs text-on-ink-soft">{{ __('finance::messages.tiles.margin', ['percent' => $totals['margin']]) }}</div>
    @endif
  </div>

  <div class="rounded-2xl border border-line bg-surface p-5 flex flex-col justify-between">
    <div>
      <div class="text-xs font-medium text-content-muted">{{ __('finance::messages.tiles.cashbox') }}</div>
      <div class="mt-2 text-2xl font-bold text-content tabular-nums">{{ number_format((float) $cashboxBalance, 0) }} <span class="text-xs font-medium text-content-muted">{{ __('finance::messages.currency') }}</span></div>
      <div class="mt-1 text-xs text-content-muted">
        {{ $lastCount ? __('finance::messages.tiles.last_count', ['time' => $lastCount->counted_at->format('Y-m-d H:i')]) : __('finance::messages.tiles.no_count') }}
      </div>
    </div>
    <button type="button" x-data @click="$dispatch('open-modal', 'count-cashbox-modal')" class="mt-3 rounded-lg border border-line px-3 py-1.5 text-xs font-semibold text-content-secondary hover:bg-surface-muted">
      {{ __('finance::messages.tiles.count_btn') }}
    </button>
  </div>
</div>
