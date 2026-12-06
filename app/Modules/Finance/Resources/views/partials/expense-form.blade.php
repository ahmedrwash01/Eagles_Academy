<form id="expense-form" method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="rounded-2xl border border-line bg-surface p-5 space-y-3.5">
  @csrf
  <h2 class="text-base font-semibold text-content">{{ __('finance::messages.expense_form.title') }}</h2>

  <div>
    <label class="block text-xs font-semibold text-content-secondary">{{ __('finance::messages.expense_form.category') }}</label>
    <select name="expense_category_id" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
      @foreach ($categoryTotals as $row)
        <option value="{{ $row['category']->id }}" @selected((int) old('expense_category_id') === $row['category']->id)>{{ $row['category']->name }}</option>
      @endforeach
    </select>
    <p class="mt-1 text-[11px] text-content-hint">{{ __('finance::messages.expense_form.category_hint') }}</p>
  </div>

  <div class="grid grid-cols-2 gap-3">
    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('finance::messages.expense_form.amount') }}</label>
      <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs tabular-nums">
    </div>
    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('finance::messages.expense_form.date') }}</label>
      <input type="date" name="spent_on" value="{{ old('spent_on', now()->format('Y-m-d')) }}" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
    </div>
  </div>

  <div>
    <label class="block text-xs font-semibold text-content-secondary">{{ __('finance::messages.expense_form.description') }}</label>
    <input type="text" name="description" value="{{ old('description') }}" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-xs">
  </div>

  <div x-data="{ paidFrom: '{{ old('paid_from', 'cashbox') }}' }" class="space-y-3">
    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('finance::messages.expense_form.paid_from') }}</label>
      <select name="paid_from" x-model="paidFrom" class="mt-1 w-full rounded-xl border border-line bg-surface px-3 py-2 text-xs text-content">
        @foreach ($paidFromOptions as $opt)
          <option value="{{ $opt->value }}">{{ __("finance::messages.paid_from.{$opt->value}") }}</option>
        @endforeach
      </select>
    </div>
    <div x-show="paidFrom === 'account'" x-cloak>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('finance::messages.expense_form.payment_account') }}</label>
      <select name="payment_account_id" class="mt-1 w-full rounded-xl border border-line bg-surface px-3 py-2 text-xs text-content">
        <option value="">—</option>
        @foreach ($paymentAccounts ?? [] as $acc)
          <option value="{{ $acc->id }}" @selected((int) old('payment_account_id') === $acc->id)>{{ $acc->provider_label }} — {{ $acc->account_name }}</option>
        @endforeach
      </select>
    </div>
  </div>

  <div>
    <label class="block text-xs font-semibold text-content-secondary">{{ __('finance::messages.expense_form.receipt') }}</label>
    <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf" class="mt-1 w-full text-xs">
  </div>

  <x-ui::button type="submit" variant="primary" class="w-full">{{ __('finance::messages.expense_form.save') }}</x-ui::button>
</form>
