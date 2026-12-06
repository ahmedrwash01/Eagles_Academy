<x-layout::app :title="__('pos::messages.shift.breadcrumb')">
  <x-ui::page-header
    :title="__('pos::messages.shift.breadcrumb')"
    :subtitle="$shift ? ($shift->cashier->name.' · '.$shift->opened_at->format('Y-m-d H:i')) : ''"
  >
    <x-slot:actions>
      @if ($shift)
        <x-ui::button tag="a" :href="route('pos.shift.report', $shift)" target="_blank" variant="secondary">
          {{ __('pos::messages.shift.report_pdf') }}
        </x-ui::button>
      @endif
      <x-ui::button tag="a" :href="route('pos.index')" variant="primary">
        {{ __('pos::messages.shift.new_invoice') }}
      </x-ui::button>
    </x-slot:actions>
  </x-ui::page-header>

  @if (session('status'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
  @endif

  @if ($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
  @endif

  @if ($shift && $totals)
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
      <div class="rounded-2xl border border-line bg-surface p-4"><div class="text-xs text-content-muted">{{ __('pos::messages.shift.opening') }}</div><div class="mt-1 text-xl font-bold tabular-nums">{{ number_format((float) $totals['openingBalance'], 0) }}</div></div>
      <div class="rounded-2xl border border-line bg-surface p-4"><div class="text-xs text-content-muted">{{ __('pos::messages.shift.cash', ['count' => $totals['cashCount']]) }}</div><div class="mt-1 text-xl font-bold tabular-nums">{{ number_format((float) $totals['cashSales'], 0) }}</div></div>
      <div class="rounded-2xl border border-line bg-surface p-4"><div class="text-xs text-content-muted">{{ __('pos::messages.shift.electronic') }}</div><div class="mt-1 text-xl font-bold tabular-nums">{{ number_format((float) $totals['electronicSales'], 0) }}</div></div>
      <div class="rounded-2xl border border-line bg-surface p-4"><div class="text-xs text-rose-600">{{ __('pos::messages.shift.returns') }}</div><div class="mt-1 text-xl font-bold text-rose-700 tabular-nums">{{ number_format((float) $totals['returnsTotal'], 0) }}</div></div>
      <div class="rounded-2xl bg-ink border border-ink-border p-4 text-on-ink"><div class="text-xs text-on-ink-soft">{{ __('pos::messages.shift.expected') }}</div><div class="mt-1 text-xl font-bold tabular-nums">{{ number_format((float) $totals['expectedCash'], 0) }}</div></div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
      <div class="lg:col-span-8">
        @include('pos::shift.partials.invoices-card', ['invoices' => $invoices, 'counts' => $counts, 'tab' => $tab, 'isOwner' => $isOwner])
      </div>

      <div class="space-y-6 lg:col-span-4">
        <div class="rounded-2xl border border-line bg-surface p-5 space-y-4">
          <h3 class="text-base font-semibold text-content">{{ __('pos::messages.shift.close_title') }}</h3>
          @if ($shift->isOpen())
            <form method="POST" action="{{ route('pos.shift.close', $shift) }}" x-data="{ expected: {{ (float) $totals['expectedCash'] }}, counted: {{ (float) $totals['expectedCash'] }} }" class="space-y-3">
              @csrf
              <div class="text-xs text-content-muted">{{ __('pos::messages.shift.expected') }}: <strong class="text-content tabular-nums">{{ number_format((float) $totals['expectedCash'], 2) }}</strong></div>
              <div>
                <label class="block text-xs font-semibold text-content-secondary">{{ __('pos::messages.shift.counted_cash') }}</label>
                <input type="number" step="0.01" min="0" name="counted_cash" x-model="counted" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm tabular-nums">
              </div>
              <div class="text-xs" :class="(counted - expected) < 0 ? 'text-rose-600 font-semibold' : 'text-content-muted'">
                {{ __('pos::messages.shift.difference') }}: <span class="tabular-nums" x-text="(counted - expected).toFixed(2)"></span>
              </div>
              <div>
                <label class="block text-xs font-semibold text-content-secondary">{{ __('pos::messages.shift.close_note') }}</label>
                <input type="text" name="close_note" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
              </div>
              <x-ui::button type="submit" variant="primary" class="w-full">{{ __('pos::messages.shift.close_submit') }}</x-ui::button>
            </form>
          @else
            <div class="text-xs text-content-muted space-y-1">
              <div>{{ __('pos::messages.shift.closed_summary', ['time' => $shift->closed_at?->format('Y-m-d H:i')]) }}</div>
              <div>{{ __('pos::messages.shift.counted_cash') }}: <strong class="tabular-nums">{{ $shift->counted_cash }}</strong></div>
              <div>{{ __('pos::messages.shift.difference') }}: <strong class="tabular-nums">{{ $shift->difference }}</strong></div>
            </div>
          @endif
        </div>

        @if ($selectedInvoice)
          <div class="rounded-2xl border border-line bg-surface p-5 space-y-2 text-xs">
            <div class="flex justify-between font-semibold text-content">
              <span>{{ __('pos::messages.shift.receipt_preview') }}</span>
              <a href="{{ route('pos.invoices.receipt', $selectedInvoice) }}" target="_blank" class="text-content-muted hover:underline">{{ __('pos::messages.shift.print') }}</a>
            </div>
            <div class="text-content-muted">{{ $selectedInvoice->number }} · {{ $selectedInvoice->customer_name ?? $selectedInvoice->player?->name }}</div>
            <div class="divide-y divide-divider pt-2">
              @foreach ($selectedInvoice->lines as $line)
                <div class="flex justify-between py-1.5"><span>{{ app()->getLocale() === 'ar' ? $line->title_ar : $line->title_en }}</span><span class="tabular-nums">{{ $line->net_total }}</span></div>
              @endforeach
            </div>
          </div>
        @endif
      </div>
    </div>
  @endif

  <div class="mt-8">
    @include('pos::shift.partials.inventory-card', ['inventoryRows' => $inventoryRows, 'kitSizes' => $kitSizes])
  </div>
</x-layout::app>
