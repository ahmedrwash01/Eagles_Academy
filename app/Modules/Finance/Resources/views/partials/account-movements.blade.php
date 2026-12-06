<div class="rounded-2xl border border-line bg-surface p-5 space-y-3">
  <h2 class="text-base font-semibold text-content">{{ __('finance::messages.account_movements.title') }}</h2>
  <div class="overflow-x-auto">
    <table class="w-full text-start text-xs">
      <thead class="border-b border-divider bg-surface-muted text-content-muted">
        <tr>
          <th class="px-3 py-2 text-start font-medium">{{ __('finance::messages.account_movements.account') }}</th>
          <th class="px-3 py-2 text-end font-medium">{{ __('finance::messages.account_movements.in') }}</th>
          <th class="px-3 py-2 text-end font-medium">{{ __('finance::messages.account_movements.out') }}</th>
          <th class="px-3 py-2 text-end font-medium">{{ __('finance::messages.account_movements.net') }}</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-divider">
        @foreach ($accountMovements as $row)
          <tr>
            <td class="px-3 py-2 font-medium text-content">{{ $row['label'] }}</td>
            <td class="px-3 py-2 text-end tabular-nums text-emerald-600">{{ number_format($row['revenue_in'], 2) }}</td>
            <td class="px-3 py-2 text-end tabular-nums text-rose-600">{{ number_format($row['expenses_out'], 2) }}</td>
            <td class="px-3 py-2 text-end font-semibold tabular-nums text-content">{{ number_format($row['net'], 2) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
