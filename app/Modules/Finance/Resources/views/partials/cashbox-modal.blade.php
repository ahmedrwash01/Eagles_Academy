<x-ui::modal name="count-cashbox-modal" :title="__('finance::messages.cashbox_modal.title')">
  <form method="POST" action="{{ route('cashbox.count') }}" x-data="{ expected: {{ (float) $cashboxBalance }}, counted: {{ (float) $cashboxBalance }} }" class="space-y-4">
    @csrf
    <div class="text-xs text-content-muted">
      {{ __('finance::messages.cashbox_modal.expected') }}: <strong class="text-content tabular-nums">{{ number_format((float) $cashboxBalance, 2) }}</strong>
    </div>
    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('finance::messages.cashbox_modal.counted') }}</label>
      <input type="number" step="0.01" min="0" name="counted_amount" x-model="counted" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm tabular-nums">
    </div>
    <div class="text-xs" :class="(counted - expected) !== 0 ? 'font-semibold text-amber-700' : 'text-content-muted'">
      {{ __('finance::messages.cashbox_modal.difference') }}: <span class="tabular-nums" x-text="(counted - expected).toFixed(2)"></span>
    </div>
    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('finance::messages.cashbox_modal.note') }}</label>
      <input type="text" name="note" class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm">
    </div>
    <div class="flex justify-end gap-2 pt-2">
      <x-ui::button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'count-cashbox-modal')">{{ __('finance::messages.cashbox_modal.cancel') }}</x-ui::button>
      <x-ui::button type="submit" variant="primary">{{ __('finance::messages.cashbox_modal.submit') }}</x-ui::button>
    </div>
  </form>
</x-ui::modal>
