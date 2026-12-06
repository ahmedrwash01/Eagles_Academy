<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>{{ __('billing::messages.receipt.title', ['id' => $payment->id]) }}</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-background p-6 text-content">
  <div class="mx-auto max-w-md rounded-2xl border border-line bg-surface p-6 space-y-4">
    <div class="flex items-center justify-between border-b border-divider pb-4">
      <div>
        <h1 class="text-lg font-bold">{{ __('shared::navigation.brand') }}</h1>
        <p class="text-xs text-content-muted">{{ __('billing::messages.receipt.title', ['id' => $payment->id]) }}</p>
      </div>
      <button type="button" x-data x-on:click="window.print()" class="rounded-lg bg-strong px-3 py-1.5 text-xs font-medium text-on-strong print:hidden">
        {{ __('billing::messages.receipt.print') }}
      </button>
    </div>

    <div class="space-y-2 text-sm">
      <div class="flex justify-between"><span class="text-slate-500">{{ __('billing::messages.table.player') }}</span><strong>{{ $payment->player?->name ?? '—' }}</strong></div>
      <div class="flex justify-between"><span class="text-slate-500">{{ __('billing::messages.table.item') }}</span><span>{{ $payment->description ?: __($payment->purpose->labelKey()) }}</span></div>
      <div class="flex justify-between"><span class="text-slate-500">{{ __('billing::messages.table.method') }}</span><span>{{ __($payment->method->labelKey()) }}</span></div>
      @if ($payment->paymentAccount)
        <div class="flex justify-between"><span class="text-slate-500">{{ __('billing::messages.review.account') }}</span><span>{{ $payment->paymentAccount->provider_label }}</span></div>
      @endif
      <div class="flex justify-between"><span class="text-slate-500">{{ __('billing::messages.table.date') }}</span><span dir="ltr">{{ $payment->paid_at?->format('Y-m-d H:i') }}</span></div>
      <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold">
        <span>{{ __('billing::messages.table.amount') }}</span>
        <span>{{ number_format((float) $payment->amount, 2) }} {{ __('billing::messages.stats.currency') }}</span>
      </div>
    </div>
  </div>
</body>
</html>
