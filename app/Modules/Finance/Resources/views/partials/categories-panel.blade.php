<div class="rounded-2xl border border-line bg-surface p-5 space-y-4" x-data="{ editId: null }">
  <div>
    <h2 class="text-base font-semibold text-content">{{ __('finance::messages.categories.title') }}</h2>
    <p class="mt-0.5 text-[11px] text-content-hint">{{ __('finance::messages.categories.archive_note') }}</p>
  </div>

  <form method="POST" action="{{ route('expense-categories.store') }}" class="grid grid-cols-1 gap-2 sm:grid-cols-3">
    @csrf
    <input type="text" name="name_ar" required placeholder="{{ __('finance::messages.categories.add_ar') }}" class="rounded-xl border border-line px-2.5 py-1.5 text-xs">
    <input type="text" name="name_en" placeholder="{{ __('finance::messages.categories.add_en') }}" class="rounded-xl border border-line px-2.5 py-1.5 text-xs">
    <button type="submit" class="rounded-xl bg-strong px-3 py-1.5 text-xs font-semibold text-on-strong">{{ __('finance::messages.categories.add_btn') }}</button>
  </form>

  <div class="divide-y divide-divider max-h-72 overflow-y-auto">
    @foreach ($categoryTotals as $row)
      @php $cat = $row['category']; @endphp
      <div class="py-2.5 text-xs">
        <div class="flex items-center justify-between gap-2">
          <div>
            <div class="font-semibold text-content">{{ $cat->name }}</div>
            <div class="text-[11px] text-content-muted">
              {{ $row['total'] > 0 ? __('finance::messages.categories.period_total', ['amount' => number_format($row['total'], 0)]) : __('finance::messages.categories.unused') }}
            </div>
          </div>
          <div class="flex items-center gap-1.5">
            <button type="button" @click="editId = editId === {{ $cat->id }} ? null : {{ $cat->id }}" class="rounded border border-line px-2 py-1 text-[11px]">{{ __('finance::messages.categories.edit') }}</button>
            <form method="POST" action="{{ route('expense-categories.destroy', $cat) }}">
              @csrf @method('DELETE')
              <button type="submit" class="rounded border border-rose-200 px-2 py-1 text-[11px] text-rose-700">{{ __('finance::messages.categories.delete') }}</button>
            </form>
          </div>
        </div>

        <form x-show="editId === {{ $cat->id }}" x-cloak method="POST" action="{{ route('expense-categories.update', $cat) }}" class="mt-2 grid grid-cols-3 gap-1.5">
          @csrf @method('PUT')
          <input type="text" name="name_ar" value="{{ $cat->name_ar }}" required class="rounded-lg border border-line px-2 py-1 text-xs">
          <input type="text" name="name_en" value="{{ $cat->name_en }}" class="rounded-lg border border-line px-2 py-1 text-xs">
          <button type="submit" class="rounded-lg bg-strong px-2 py-1 text-xs text-on-strong">{{ __('finance::messages.expense_form.save') }}</button>
        </form>
      </div>
    @endforeach
  </div>
</div>
