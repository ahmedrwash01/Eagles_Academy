<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="utf-8">
  <title>{{ __('finance::messages.title') }} — {{ $range->label }}</title>
  <style>
    @page { size: A4; margin: 16mm; }
    body { font-family: system-ui, sans-serif; font-size: 12px; color: #0f172a; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { border-bottom: 1px solid #e2e8f0; padding: 6px 8px; text-align: start; }
    .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin: 12px 0; }
    .box { border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px; }
    @media print { .no-print { display: none; } }
  </style>
</head>
<body>
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <div>
      <h2 style="margin:0;">Eagles Academy — {{ $branchName }}</h2>
      <div>{{ __('finance::messages.title') }} · {{ $range->label }}</div>
      <div style="font-size:11px;color:#64748b;">{{ __('finance::messages.report.generated_by', ['name' => $generatedBy, 'date' => now()->format('Y-m-d H:i')]) }}</div>
    </div>
    <button class="no-print" type="button" onclick="window.print()">{{ __('finance::messages.report.print') }}</button>
  </div>

  <div class="grid">
    <div class="box"><div>{{ __('finance::messages.tiles.revenue') }}</div><strong>{{ number_format($totals['revenue'], 2) }}</strong></div>
    <div class="box"><div>{{ __('finance::messages.tiles.expenses') }}</div><strong>{{ number_format($totals['expenses'], 2) }}</strong></div>
    <div class="box"><div>{{ __('finance::messages.tiles.net') }}</div><strong>{{ number_format($totals['net'], 2) }}</strong></div>
  </div>

  @if ($range->range === 'year')
    <h3>{{ __('finance::messages.report.monthly_breakdown') }}</h3>
    <table>
      <thead><tr><th>{{ __('finance::messages.report.month') }}</th><th>{{ __('finance::messages.tiles.revenue') }}</th><th>{{ __('finance::messages.tiles.expenses') }}</th><th>{{ __('finance::messages.tiles.net') }}</th></tr></thead>
      <tbody>
        @foreach ($monthlyBreakdown as $m)
          <tr><td>{{ $m['label'] }}</td><td>{{ number_format($m['revenue'], 2) }}</td><td>{{ number_format($m['expenses'], 2) }}</td><td>{{ number_format($m['net'], 2) }}</td></tr>
        @endforeach
      </tbody>
    </table>
  @else
    <h3>{{ __('finance::messages.table.title') }}</h3>
    <table>
      <thead><tr><th>{{ __('finance::messages.table.date') }}</th><th>{{ __('finance::messages.table.description') }}</th><th>{{ __('finance::messages.table.item_source') }}</th><th>{{ __('finance::messages.table.amount') }}</th></tr></thead>
      <tbody>
        @foreach ($transactions as $row)
          <tr><td>{{ $row['date'] }}</td><td>{{ $row['description'] }}</td><td>{{ $row['badge'] }}</td><td>{{ $row['signedAmount'] }}</td></tr>
        @endforeach
      </tbody>
    </table>
  @endif
</body>
</html>
