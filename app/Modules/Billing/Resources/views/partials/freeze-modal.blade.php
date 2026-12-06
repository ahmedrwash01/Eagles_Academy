@use('App\Modules\Billing\Enums\FreezeReason')

<x-ui::modal name="freeze-subscription-modal" :title="__('billing::messages.freeze.modal_title')">
  <form method="POST" action="{{ route('subscriptions.freeze', $player) }}" class="space-y-4">
    @csrf

    <div>
      <label class="block text-xs font-semibold text-content-secondary">{{ __('billing::messages.freeze.reason') }}</label>
      <select name="reason" required class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm">
        @foreach (FreezeReason::cases() as $reason)
          <option value="{{ $reason->value }}">{{ __($reason->labelKey()) }}</option>
        @endforeach
      </select>
    </div>

    <div>
      <label class="block text-xs font-semibold text-content-secondary">
        {{ __('billing::messages.freeze.days', ['max' => $freezeMaxDays]) }}
      </label>
      <input
        type="number"
        name="days"
        min="1"
        max="{{ $freezeMaxDays }}"
        value="14"
        required
        class="mt-1 w-full rounded-xl border border-line px-3 py-2 text-sm"
      >
    </div>

    <div class="flex justify-end gap-2 pt-2">
      <x-ui::button type="button" variant="outline" x-on:click="$dispatch('close-modal', 'freeze-subscription-modal')">
        {{ __('billing::messages.freeze.cancel') }}
      </x-ui::button>
      <x-ui::button type="submit" variant="primary">
        {{ __('billing::messages.freeze.submit') }}
      </x-ui::button>
    </div>
  </form>
</x-ui::modal>
