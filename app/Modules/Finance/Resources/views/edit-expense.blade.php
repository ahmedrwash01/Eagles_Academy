<x-layout::app :title="__('finance::messages.expense_form.edit_title')">
  <x-ui::page-header :title="__('finance::messages.expense_form.edit_title')">
    <x-slot:actions>
      <x-ui::button tag="a" :href="route('finance.index')" variant="secondary">{{ __('finance::messages.expense_form.back') }}</x-ui::button>
    </x-slot:actions>
  </x-ui::page-header>

  @if ($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
  @endif

  <form method="POST" action="{{ route('expenses.update', $expense) }}" enctype="multipart/form-data" class="max-w-xl rounded-2xl border border-line bg-surface p-6 space-y-4">
    @csrf @method('PUT')
    <div>
      <label class="block text-xs font-semibold">{{ __('finance::messages.expense_form.category') }}</label>
      <select name="expense_category_id" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm">
        @foreach ($categories as $cat)
          <option value="{{ $cat->id }}" @selected((int) old('expense_category_id', $expense->expense_category_id) === $cat->id)>{{ $cat->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="block text-xs font-semibold">{{ __('finance::messages.expense_form.amount') }}</label><input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $expense->amount) }}" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></div>
      <div><label class="block text-xs font-semibold">{{ __('finance::messages.expense_form.date') }}</label><input type="date" name="spent_on" value="{{ old('spent_on', $expense->spent_on->format('Y-m-d')) }}" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></div>
    </div>
    <div><label class="block text-xs font-semibold">{{ __('finance::messages.expense_form.description') }}</label><input type="text" name="description" value="{{ old('description', $expense->description) }}" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"></div>
    <div x-data="{ paidFrom: '{{ old('paid_from', $expense->paid_from->value) }}' }" class="space-y-3">
      <div>
        <label class="block text-xs font-semibold">{{ __('finance::messages.expense_form.paid_from') }}</label>
        <select name="paid_from" x-model="paidFrom" class="mt-1 w-full rounded-xl border border-line bg-surface px-3 py-2 text-sm text-content">
          @foreach ($paidFromOptions as $opt)
            <option value="{{ $opt->value }}">{{ __("finance::messages.paid_from.{$opt->value}") }}</option>
          @endforeach
        </select>
      </div>
      <div x-show="paidFrom === 'account'" x-cloak>
        <label class="block text-xs font-semibold">{{ __('finance::messages.expense_form.payment_account') }}</label>
        <select name="payment_account_id" class="mt-1 w-full rounded-xl border border-line bg-surface px-3 py-2 text-sm text-content">
          <option value="">—</option>
          @foreach ($paymentAccounts ?? [] as $acc)
            <option value="{{ $acc->id }}" @selected((int) old('payment_account_id', $expense->payment_account_id) === $acc->id)>{{ $acc->provider_label }} — {{ $acc->account_name }}</option>
          @endforeach
        </select>
      </div>
    </div>
    <div>
      <label class="block text-xs font-semibold">{{ __('finance::messages.expense_form.receipt') }}</label>
      <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf" class="mt-1 w-full text-xs">
      @if ($expense->receipt_path)
        <label class="mt-2 inline-flex items-center gap-2 text-xs text-rose-600"><input type="checkbox" name="remove_receipt" value="1"> {{ __('finance::messages.expense_form.remove_receipt') }}</label>
      @endif
    </div>
    <div class="flex justify-end"><x-ui::button type="submit" variant="primary">{{ __('finance::messages.expense_form.save') }}</x-ui::button></div>
  </form>
</x-layout::app>
