<x-layout::app :title="__('pos::messages.title')">
  <x-ui::page-header :title="__('pos::messages.title')" :subtitle="__('pos::messages.subtitle')">
    @if ($shift)
      <x-slot:actions>
        <x-ui::button tag="a" :href="route('pos.shift.show')" variant="secondary">
          <x-lucide-receipt class="size-4" />
          <span>{{ __('pos::messages.shift_strip.manage') }}</span>
        </x-ui::button>
      </x-slot:actions>
    @endif
  </x-ui::page-header>

  @if (session('status'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
  @endif

  @if ($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
  @endif

  @if ($shift === null)
    @include('pos::partials.open-shift')
  @else
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-surface px-5 py-3 text-xs">
      <div class="flex flex-wrap items-center gap-4 text-content-muted">
        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-semibold text-emerald-800">{{ __('pos::messages.shift_strip.open') }}</span>
        <span>{{ __('pos::messages.shift_strip.cashier', ['name' => auth()->user()->name]) }}</span>
        <span>{{ __('pos::messages.shift_strip.since', ['time' => $shift->opened_at->format('H:i')]) }}</span>
        <span>{{ __('pos::messages.shift_strip.invoices', ['count' => $totals['invoiceCount'] ?? 0]) }}</span>
      </div>
      <div class="font-semibold text-content tabular-nums">
        {{ __('pos::messages.shift_strip.total', ['amount' => number_format((float) ($totals['expectedCash'] ?? 0), 0).' '.__('pos::messages.currency')]) }}
      </div>
    </div>

    @php
      $resumedLines = $resumedInvoice ? $resumedInvoice->lines->map(fn ($l) => [
          'kind' => $l->kind->value,
          'item_id' => $l->item_id,
          'size' => $l->size,
          'quantity' => $l->quantity,
      ])->values()->all() : [];
    @endphp

    <div
      x-data="posRegister({
        quoteUrl: '{{ route('pos.quote') }}',
        searchUrl: '{{ route('pos.customers.search') }}',
        checkoutUrl: '{{ route('pos.checkout') }}',
        holdUrl: '{{ route('pos.hold') }}',
        csrf: '{{ csrf_token() }}',
        player: @js($preselectedPlayer),
        customerName: @js($resumedInvoice?->customer_name),
        heldInvoiceId: @js($resumedInvoice?->id),
        lines: @js($resumedLines),
        discountType: @js($resumedInvoice?->discount_type?->value ?? 'none'),
        discountAmount: @js($resumedInvoice?->discount_amount ?? ''),
        discountReason: @js($resumedInvoice?->discount_reason ?? ''),
      })"
      class="grid grid-cols-1 gap-6 lg:grid-cols-12"
    >
      <div class="space-y-6 lg:col-span-7">
        @include('pos::partials.customer-panel')
        @include('pos::partials.catalog-panel', ['categories' => $categories, 'catalogItems' => $catalogItems])
      </div>

      <div class="lg:col-span-5">
        @include('pos::partials.invoice-panel', ['nextNumber' => $nextNumber])
      </div>
    </div>
  @endif
</x-layout::app>
