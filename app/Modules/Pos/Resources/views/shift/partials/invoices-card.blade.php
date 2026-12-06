@use('App\Modules\Pos\Enums\InvoiceStatus')

<div class="rounded-2xl border border-line bg-surface" x-data="{ returnInvoiceId: null }">
  <div class="flex flex-wrap items-center justify-between gap-3 border-b border-divider px-5 py-4">
    <div>
      <h2 class="text-base font-semibold text-content">{{ __('pos::messages.shift.invoices_title') }}</h2>
      <p class="text-[11px] text-content-muted">{{ __('pos::messages.shift.return_note') }}</p>
    </div>
    <div class="flex gap-2">
      @foreach (['all', 'returned', 'held'] as $t)
        <a href="{{ route('pos.shift.show', ['shift' => request('shift'), 'tab' => $t]) }}" class="rounded-full px-3 py-1 text-xs font-medium {{ $tab === $t ? 'bg-strong text-on-strong' : 'bg-surface-muted text-content-secondary' }}">
          {{ __("pos::messages.shift.tabs.{$t}") }} ({{ $counts[$t] ?? 0 }})
        </a>
      @endforeach
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-start text-xs">
      <thead class="border-b border-divider bg-surface-muted text-content-muted">
        <tr>
          <th class="px-4 py-3 text-start">#</th>
          <th class="px-4 py-3 text-start">{{ __('billing::messages.table.player') }}</th>
          <th class="px-4 py-3 text-start">{{ __('billing::messages.table.amount') }}</th>
          <th class="px-4 py-3 text-start">{{ __('billing::messages.table.status_action') }}</th>
          <th class="px-4 py-3 text-end"></th>
        </tr>
      </thead>
      <tbody class="divide-y divide-divider">
        @foreach ($invoices as $inv)
          <tr>
            <td class="px-4 py-3 font-medium"><a href="{{ route('pos.shift.show', ['shift' => $inv->shift_id, 'invoice' => $inv->id]) }}" class="hover:underline">{{ $inv->number }}</a></td>
            <td class="px-4 py-3">{{ $inv->customer_name ?? $inv->player?->name ?? '—' }}</td>
            <td class="px-4 py-3 tabular-nums font-semibold">{{ number_format((float) $inv->total, 0) }}</td>
            <td class="px-4 py-3">{{ __($inv->status->labelKey()) }} @if ($inv->returnApprover) ({{ $inv->returnApprover->name }}) @endif</td>
            <td class="px-4 py-3 text-end space-x-1">
              <a href="{{ route('pos.invoices.receipt', $inv) }}" target="_blank" class="rounded border border-line px-2 py-1">{{ __('pos::messages.shift.receipt_cta') }}</a>
              @if ($inv->status === InvoiceStatus::Paid)
                <button type="button" @click="returnInvoiceId = {{ $inv->id }}" class="rounded border border-rose-200 px-2 py-1 text-rose-700">{{ __('pos::messages.shift.return_cta') }}</button>
              @elseif ($inv->status === InvoiceStatus::Held)
                <a href="{{ route('pos.index', ['resume' => $inv->id]) }}" class="rounded bg-strong px-2 py-1 text-on-strong">{{ __('pos::messages.shift.resume_cta') }}</a>
                <form method="POST" action="{{ route('pos.invoices.cancel', $inv) }}" class="inline">@csrf<button type="submit" class="rounded border border-line px-2 py-1">{{ __('pos::messages.shift.cancel_cta') }}</button></form>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <div x-show="returnInvoiceId !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-surface p-6 shadow-xl" @click.outside="returnInvoiceId = null">
      <h3 class="text-base font-semibold text-content">{{ __('pos::messages.shift.return_modal_title') }}</h3>
      <form method="POST" :action="'/pos/invoices/' + returnInvoiceId + '/return'" class="mt-4 space-y-3">
        @csrf
        <input type="text" name="reason" required placeholder="{{ __('pos::messages.shift.return_reason') }}" class="w-full rounded-xl border border-line px-3 py-2 text-sm">
        @if (! $isOwner)
          <input type="text" name="manager_username" required placeholder="{{ __('pos::messages.shift.manager_username') }}" class="w-full rounded-xl border border-line px-3 py-2 text-sm">
          <input type="password" name="manager_password" required placeholder="{{ __('pos::messages.shift.manager_password') }}" class="w-full rounded-xl border border-line px-3 py-2 text-sm">
        @endif
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" @click="returnInvoiceId = null" class="rounded-xl border border-line px-4 py-2 text-xs">{{ __('pos::messages.cart.cancel') }}</button>
          <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white">{{ __('pos::messages.shift.confirm_return') }}</button>
        </div>
      </form>
    </div>
  </div>
</div>
