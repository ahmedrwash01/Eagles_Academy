@use('App\Modules\Finance\Enums\TransactionType')

<div class="rounded-2xl border border-line bg-surface">
  <div class="flex flex-wrap items-center justify-between gap-3 border-b border-divider px-5 py-4">
    <h2 class="text-base font-semibold text-content">{{ __('finance::messages.table.title') }}</h2>
    <div class="flex gap-2">
      @foreach (['all', 'revenue', 'expenses'] as $key)
        <a href="{{ route('finance.index', array_merge($range->queryParams(), ['tab' => $key])) }}" class="rounded-full px-3 py-1 text-xs font-medium {{ $tab === $key ? 'bg-strong text-on-strong' : 'bg-surface-muted text-content-secondary' }}">
          {{ __("finance::messages.table.{$key}") }} ({{ $txCounts[$key] ?? 0 }})
        </a>
      @endforeach
    </div>
  </div>

  @if ($transactions->isEmpty())
    <div class="p-8 text-center text-sm text-content-muted">{{ __('finance::messages.table.empty') }}</div>
  @else
    <div class="overflow-x-auto">
      <table class="w-full text-start text-xs">
        <thead class="border-b border-divider bg-surface-muted text-content-muted">
          <tr>
            <th class="px-4 py-3 text-start">{{ __('finance::messages.table.date') }}</th>
            <th class="px-4 py-3 text-start">{{ __('finance::messages.table.description') }}</th>
            <th class="px-4 py-3 text-start">{{ __('finance::messages.table.item_source') }}</th>
            <th class="px-4 py-3 text-start">{{ __('finance::messages.table.method') }}</th>
            <th class="px-4 py-3 text-start">{{ __('finance::messages.table.by') }}</th>
            <th class="px-4 py-3 text-end">{{ __('finance::messages.table.amount') }}</th>
            <th class="px-4 py-3 text-end"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-divider">
          @foreach ($transactions as $row)
            <tr>
              <td class="px-4 py-3 text-content-muted">{{ $row['date'] }}</td>
              <td class="px-4 py-3 font-medium text-content">{{ $row['description'] }}</td>
              <td class="px-4 py-3"><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-[11px]">{{ $row['badge'] }}</span></td>
              <td class="px-4 py-3 text-content-muted">{{ $row['method'] }}</td>
              <td class="px-4 py-3 text-content-muted">{{ $row['by'] }}</td>
              <td class="px-4 py-3 text-end font-bold tabular-nums {{ $row['type'] === TransactionType::Revenue ? 'text-emerald-700' : 'text-rose-600' }}">
                {{ $row['type'] === TransactionType::Revenue ? '+' : '' }}{{ number_format($row['amount'], 0) }}
              </td>
              <td class="px-4 py-3 text-end space-x-1">
                @if ($row['type'] === TransactionType::Expense)
                  @if ($row['hasReceipt'])
                    <a href="{{ route('expenses.receipt', $row['id']) }}" target="_blank" class="rounded border border-line px-2 py-1">{{ __('finance::messages.table.view_receipt') }}</a>
                  @endif
                  <a href="{{ route('expenses.edit', $row['id']) }}" class="rounded border border-line px-2 py-1">{{ __('finance::messages.table.edit') }}</a>
                  <form method="POST" action="{{ route('expenses.destroy', $row['id']) }}" class="inline" onsubmit="return confirm('{{ __('finance::messages.table.delete_confirm') }}')">
                    @csrf @method('DELETE')
                    <button type="submit" class="rounded border border-rose-200 px-2 py-1 text-rose-700">{{ __('finance::messages.table.delete') }}</button>
                  </form>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if ($transactions->hasPages())
      <div class="border-t border-divider px-5 py-3">{{ $transactions->links() }}</div>
    @endif
  @endif
</div>
