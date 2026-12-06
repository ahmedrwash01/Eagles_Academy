<div class="mx-auto max-w-md rounded-2xl border border-line bg-surface p-6 space-y-4">
  <div>
    <h2 class="text-base font-semibold text-content">{{ __('pos::messages.open_shift.title') }}</h2>
    <p class="mt-1 text-xs text-content-muted">{{ __('pos::messages.open_shift.subtitle') }}</p>
  </div>

  <form method="POST" action="{{ route('pos.shift.open') }}" class="space-y-4">
    @csrf
    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('pos::messages.open_shift.opening_balance') }}</label>
      <input type="number" step="0.01" min="0" name="opening_balance" value="{{ old('opening_balance', '1000') }}" required class="mt-1.5 w-full rounded-xl border border-line px-3 py-2 text-sm tabular-nums">
    </div>
    <x-ui::button type="submit" variant="primary" class="w-full">{{ __('pos::messages.open_shift.submit') }}</x-ui::button>
  </form>
</div>
