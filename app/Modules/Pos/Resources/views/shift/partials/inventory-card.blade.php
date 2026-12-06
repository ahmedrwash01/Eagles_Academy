<div class="rounded-2xl border border-line bg-surface" x-data="{ openStock: false }">
  <div class="flex flex-wrap items-center justify-between gap-3 border-b border-divider px-5 py-4">
    <div>
      <h2 class="text-base font-semibold text-content">{{ __('inventory::messages.title') }}</h2>
      <p class="text-[11px] text-content-muted">{{ __('inventory::messages.price_note') }}</p>
    </div>
    <div class="flex gap-2">
      <button type="button" @click="openStock = true" class="rounded-xl border border-line px-3 py-1.5 text-xs font-medium text-content-secondary">{{ __('inventory::messages.add_qty') }}</button>
      <a href="{{ route('pos.inventory.products.create') }}" class="rounded-xl bg-strong px-3 py-1.5 text-xs font-medium text-on-strong">{{ __('inventory::messages.new_item') }}</a>
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-start text-xs">
      <thead class="border-b border-divider bg-surface-muted text-content-muted">
        <tr>
          <th class="px-4 py-3 text-start">{{ __('inventory::messages.table.item') }}</th>
          <th class="px-4 py-3 text-start">{{ __('inventory::messages.table.price') }}</th>
          @foreach ($kitSizes as $size)
            <th class="px-3 py-3 text-center">{{ $size }}</th>
          @endforeach
          <th class="px-4 py-3 text-center">{{ __('inventory::messages.table.total') }}</th>
          <th class="px-4 py-3 text-start">{{ __('inventory::messages.table.alerts') }}</th>
          <th class="px-4 py-3 text-end"></th>
        </tr>
      </thead>
      <tbody class="divide-y divide-divider">
        @foreach ($inventoryRows as $row)
          @php $p = $row['product']; @endphp
          <tr>
            <td class="px-4 py-3 font-medium text-content">{{ $p->name }}</td>
            <td class="px-4 py-3 tabular-nums">{{ number_format((float) $p->price, 0) }}</td>
            @foreach ($kitSizes as $size)
              @php $qty = $p->has_sizes ? ($row['levelsBySize'][$size] ?? 0) : null; @endphp
              <td class="px-3 py-3 text-center tabular-nums {{ $qty === 0 ? 'font-bold text-rose-600' : ($qty !== null && $qty <= $p->low_stock_threshold ? 'font-semibold text-amber-600' : 'text-content-muted') }}">
                {{ $qty ?? '—' }}
              </td>
            @endforeach
            <td class="px-4 py-3 text-center font-bold tabular-nums">{{ $row['total'] }}</td>
            <td class="px-4 py-3 text-rose-600">{{ collect($row['alerts'])->pluck('message')->implode(' · ') ?: '—' }}</td>
            <td class="px-4 py-3 text-end"><a href="{{ route('pos.inventory.products.edit', $p) }}" class="rounded border border-line px-2 py-1">{{ __('inventory::messages.table.edit') }}</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <div x-show="openStock" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-surface p-6 shadow-xl" @click.outside="openStock = false">
      <h3 class="text-base font-semibold text-content">{{ __('inventory::messages.add_qty') }}</h3>
      <form method="POST" action="{{ route('pos.inventory.stock.store') }}" class="mt-4 space-y-3">
        @csrf
        <select name="product_id" required class="w-full rounded-xl border border-line px-3 py-2 text-sm">
          @foreach ($inventoryRows as $row)
            <option value="{{ $row['product']->id }}">{{ $row['product']->name }}</option>
          @endforeach
        </select>
        <select name="size" class="w-full rounded-xl border border-line px-3 py-2 text-sm">
          <option value="">—</option>
          @foreach ($kitSizes as $size)
            <option value="{{ $size }}">{{ $size }}</option>
          @endforeach
        </select>
        <input type="number" name="quantity" min="1" value="5" required class="w-full rounded-xl border border-line px-3 py-2 text-sm">
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" @click="openStock = false" class="rounded-xl border border-line px-4 py-2 text-xs">{{ __('pos::messages.cart.cancel') }}</button>
          <button type="submit" class="rounded-xl bg-strong px-4 py-2 text-xs font-semibold text-on-strong">{{ __('inventory::messages.add_qty') }}</button>
        </div>
      </form>
    </div>
  </div>
</div>
