@props(['banner'])

@if ($banner->ad_value !== null && (float) $banner->ad_value > 0)
    <x-ui::card>
        @if ($banner->payment_id !== null)
            <p class="text-sm font-semibold text-status-success">
                {{ __('banners::messages.meta.ad_paid', ['amount' => \App\Modules\Shared\Support\Format::money($banner->ad_value)]) }}
            </p>
        @else
            <form method="POST" action="{{ route('banners.ad-payment', $banner) }}" class="flex flex-wrap items-end justify-between gap-3">
                @csrf
                <x-ui::field :label="__('banners::messages.fields.payment_method')">
                    <select name="method" class="h-10 rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                        <option value="cash">{{ __('billing::messages.methods.cash') }}</option>
                        <option value="bank_transfer">{{ __('billing::messages.methods.bank_transfer') }}</option>
                    </select>
                </x-ui::field>
                <x-ui::button type="submit" variant="primary" size="sm">{{ __('banners::messages.actions.record_payment') }}</x-ui::button>
            </form>
        @endif
    </x-ui::card>
@endif
