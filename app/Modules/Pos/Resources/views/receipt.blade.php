<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <title>{{ $invoice->number }}</title>
  <style>
    @page { size: 80mm auto; margin: 4mm; }
    body { font-family: system-ui, sans-serif; width: 72mm; margin: 0 auto; font-size: 12px; color: #0f172a; }
    .center { text-align: center; }
    .row { display: flex; justify-content: space-between; margin: 4px 0; }
    .divider { border-top: 1px dashed #94a3b8; margin: 8px 0; }
    @media print { .no-print { display: none; } }
  </style>
</head>
<body>
  <div class="center">
    <strong>Eagles Academy</strong>
    <div>{{ $invoice->number }}</div>
    <div>{{ ($invoice->paid_at ?? $invoice->created_at)?->format('Y-m-d H:i') }}</div>
    <div>{{ $invoice->customer_name ?? $invoice->player?->name ?? '—' }}</div>
  </div>
  <div class="divider"></div>
  @foreach ($invoice->lines as $line)
    <div class="row">
      <span>{{ app()->getLocale() === 'ar' ? $line->title_ar : $line->title_en }} × {{ $line->quantity }}</span>
      <span>{{ number_format((float) $line->net_total, 2) }}</span>
    </div>
  @endforeach
  <div class="divider"></div>
  <div class="row"><span>{{ __('pos::messages.cart.subtotal') }}</span><span>{{ number_format((float) $invoice->subtotal, 2) }}</span></div>
  @if ((float) $invoice->discount_amount > 0)
    <div class="row"><span>{{ __('pos::messages.cart.discount') }}</span><span>-{{ number_format((float) $invoice->discount_amount, 2) }}</span></div>
  @endif
  <div class="row"><strong>{{ __('pos::messages.cart.total') }}</strong><strong>{{ number_format((float) $invoice->total, 2) }} {{ __('pos::messages.currency') }}</strong></div>
  @if ($invoice->payment_method)
    <div class="row"><span>{{ __('pos::messages.cart.method') }}</span><span>{{ __($invoice->payment_method->labelKey()) }}</span></div>
  @endif
  <div class="center no-print" style="margin-top: 14px;">
    <button type="button" onclick="window.print()">{{ __('pos::messages.shift.print') }}</button>
  </div>
</body>
</html>
