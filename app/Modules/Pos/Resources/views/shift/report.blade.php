<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <title>Shift #{{ $shift->id }}</title>
  <style>
    @page { size: A4; margin: 16mm; }
    body { font-family: system-ui, sans-serif; font-size: 13px; color: #0f172a; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    th, td { border-bottom: 1px solid #e2e8f0; padding: 8px; text-align: start; }
    .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: 12px; }
    .box { border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px; }
    @media print { .no-print { display: none; } }
  </style>
</head>
<body>
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <div>
      <h2 style="margin:0;">Eagles Academy — {{ __('pos::messages.shift_strip.manage') }}</h2>
      <div>{{ $shift->cashier->name }} · {{ $shift->opened_at->format('Y-m-d H:i') }}</div>
    </div>
    <button class="no-print" type="button" onclick="window.print()">{{ __('pos::messages.shift.print') }}</button>
  </div>
  <div class="grid">
    <div class="box"><div>{{ __('pos::messages.shift.opening') }}</div><strong>{{ $totals['openingBalance'] }}</strong></div>
    <div class="box"><div>{{ __('pos::messages.shift.cash', ['count' => $totals['cashCount']]) }}</div><strong>{{ $totals['cashSales'] }}</strong></div>
    <div class="box"><div>{{ __('pos::messages.shift.electronic') }}</div><strong>{{ $totals['electronicSales'] }}</strong></div>
    <div class="box"><div>{{ __('pos::messages.shift.expected') }}</div><strong>{{ $totals['expectedCash'] }}</strong></div>
  </div>
  <table>
    <thead><tr><th>#</th><th>{{ __('billing::messages.table.player') }}</th><th>{{ __('billing::messages.table.amount') }}</th><th>{{ __('billing::messages.table.method') }}</th><th>{{ __('billing::messages.table.status_action') }}</th></tr></thead>
    <tbody>
      @foreach ($shift->invoices as $inv)
        <tr>
          <td>{{ $inv->number }}</td>
          <td>{{ $inv->customer_name ?? $inv->player?->name ?? '—' }}</td>
          <td>{{ number_format((float) $inv->total, 2) }}</td>
          <td>{{ $inv->payment_method ? __($inv->payment_method->labelKey()) : '—' }}</td>
          <td>{{ __($inv->status->labelKey()) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</body>
</html>
