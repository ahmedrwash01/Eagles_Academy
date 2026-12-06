<div class="space-y-4">
  <div class="rounded-2xl border border-line bg-surface p-5 space-y-3">
    <h2 class="text-sm font-semibold text-content">{{ __('finance::messages.breakdown.revenue_title') }}</h2>
    @foreach ($revenueBySource as $row)
      <div class="space-y-1 text-xs">
        <div class="flex justify-between"><span class="text-content-muted">{{ $row['label'] }}</span><span class="font-semibold tabular-nums">{{ number_format($row['amount'], 0) }}</span></div>
        <div class="h-1.5 w-full rounded-full bg-surface-muted"><div class="h-full rounded-full bg-strong" style="width: {{ $row['percent'] }}%"></div></div>
      </div>
    @endforeach
  </div>

  <div class="rounded-2xl border border-line bg-surface p-5 space-y-3">
    <h2 class="text-sm font-semibold text-content">{{ __('finance::messages.breakdown.expenses_title') }}</h2>
    @if ($expensesByCategory === [])
      <div class="text-xs text-content-hint">{{ __('finance::messages.breakdown.no_expenses') }}</div>
    @else
      @foreach ($expensesByCategory as $row)
        <div class="space-y-1 text-xs">
          <div class="flex justify-between"><span class="text-content-muted">{{ $row['name'] }}</span><span class="font-semibold tabular-nums">{{ number_format($row['amount'], 0) }}</span></div>
          <div class="h-1.5 w-full rounded-full bg-surface-muted"><div class="h-full rounded-full bg-rose-500" style="width: {{ $row['percent'] }}%"></div></div>
        </div>
      @endforeach
    @endif
  </div>
</div>
