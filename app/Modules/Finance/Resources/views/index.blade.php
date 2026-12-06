<x-layout::app :title="__('finance::messages.title')">
  <x-ui::page-header :title="__('finance::messages.title')" :subtitle="__('finance::messages.subtitle')">
    <x-slot:actions>
      <div class="inline-flex rounded-xl border border-line bg-surface p-1 text-xs font-medium">
        <a href="{{ route('finance.index', ['range' => 'month']) }}" class="rounded-lg px-3 py-1.5 {{ $range->range === 'month' ? 'bg-strong text-on-strong' : 'text-content-secondary' }}">{{ __('finance::messages.this_month') }}</a>
        <a href="{{ route('finance.index', ['range' => 'year']) }}" class="rounded-lg px-3 py-1.5 {{ $range->range === 'year' ? 'bg-strong text-on-strong' : 'text-content-secondary' }}">{{ __('finance::messages.this_year') }}</a>
      </div>

      <div class="inline-flex items-center gap-1 rounded-xl border border-line bg-surface px-2 py-1 text-xs">
        <a href="{{ route('finance.index', $range->prevParams) }}" class="rounded px-2 py-1 hover:bg-surface-muted">‹</a>
        <span class="px-2 font-semibold text-content">{{ $range->label }}</span>
        @if ($range->canGoNext)
          <a href="{{ route('finance.index', $range->nextParams) }}" class="rounded px-2 py-1 hover:bg-surface-muted">›</a>
        @endif
      </div>

      <x-ui::button tag="a" :href="route('finance.report', $range->queryParams())" target="_blank" variant="secondary">
        {{ __('finance::messages.pdf_report') }}
      </x-ui::button>
      <x-ui::button tag="a" :href="route('finance.export', array_merge($range->queryParams(), ['tab' => $tab]))" variant="secondary">
        {{ __('finance::messages.export_excel') }}
      </x-ui::button>
    </x-slot:actions>
  </x-ui::page-header>

  @if (session('status'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
  @endif

  @if ($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
  @endif

  @include('finance::partials.tiles', ['totals' => $totals, 'range' => $range, 'cashboxBalance' => $cashboxBalance, 'lastCount' => $lastCount])

  <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
    <div class="lg:col-span-4">
      @include('finance::partials.expense-form', ['categoryTotals' => $categoryTotals, 'paidFromOptions' => $paidFromOptions, 'paymentAccounts' => $paymentAccounts])
    </div>
    <div class="lg:col-span-4">
      @include('finance::partials.categories-panel', ['categoryTotals' => $categoryTotals])
    </div>
    <div class="lg:col-span-4">
      @include('finance::partials.breakdown-bars', ['revenueBySource' => $revenueBySource, 'expensesByCategory' => $expensesByCategory])
    </div>
  </div>

  <div class="mt-8">
    @include('finance::partials.account-movements', ['accountMovements' => $accountMovements])
  </div>

  <div class="mt-8">
    @include('finance::partials.transactions-table', ['transactions' => $transactions, 'txCounts' => $txCounts, 'tab' => $tab, 'range' => $range])
  </div>

  @include('finance::partials.cashbox-modal', ['cashboxBalance' => $cashboxBalance])
</x-layout::app>
