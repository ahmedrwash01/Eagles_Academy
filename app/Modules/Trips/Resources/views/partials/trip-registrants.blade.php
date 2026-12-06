@props(['trip', 'registrants', 'stats'])

<x-ui::card x-data="{
    q: '',
    items: [],
    async findPlayers() {
        if (this.q.trim().length < 2) { this.items = []; return; }
        const res = await fetch(`{{ route('pos.customers.search') }}?q=${encodeURIComponent(this.q)}`);
        if (!res.ok) { this.items = []; return; }
        const data = await res.json();
        this.items = data.players || data.items || [];
    }
}">
    <div class="mb-4 grid grid-cols-2 gap-2 sm:grid-cols-5">
        <div class="rounded-lg bg-surface-elevated p-2 text-center"><div class="text-xs text-text-muted">{{ __('trips::messages.stats.registered') }}</div><div class="text-base font-bold">{{ $stats['registered'] }}</div></div>
        <div class="rounded-lg bg-surface-elevated p-2 text-center"><div class="text-xs text-text-muted">{{ __('trips::messages.stats.paid') }}</div><div class="text-base font-bold text-status-success">{{ $stats['paid'] }}</div></div>
        <div class="rounded-lg bg-surface-elevated p-2 text-center"><div class="text-xs text-text-muted">{{ __('trips::messages.stats.unpaid') }}</div><div class="text-base font-bold text-status-warning">{{ $stats['unpaid'] }}</div></div>
        <div class="rounded-lg bg-surface-elevated p-2 text-center"><div class="text-xs text-text-muted">{{ __('trips::messages.stats.seats_left') }}</div><div class="text-base font-bold">{{ $stats['seats_left'] }}</div></div>
        <div class="rounded-lg bg-surface-elevated p-2 text-center"><div class="text-xs text-text-muted">{{ __('trips::messages.stats.revenue') }}</div><div class="text-sm font-bold">{{ \App\Modules\Shared\Support\Format::money($stats['revenue']) }}</div></div>
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div class="relative flex-1 min-w-52">
            <input type="text" x-model="q" @input.debounce.250ms="findPlayers()" placeholder="{{ __('trips::messages.fields.player_search') }}" class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-1.5 text-sm">
            <div x-show="items.length > 0" class="absolute z-10 mt-1 max-h-44 w-full overflow-auto rounded-lg border border-border-default bg-surface-base shadow-lg">
                <template x-for="p in items" :key="p.id">
                    <form method="POST" action="{{ route('content.trips.registrants.store', $trip) }}">
                        @csrf
                        <input type="hidden" name="player_id" :value="p.id">
                        <button type="submit" class="flex w-full items-center justify-between px-3 py-2 text-start text-sm hover:bg-surface-muted">
                            <span x-text="p.name"></span>
                            <span class="text-xs text-brand-primary">{{ __('trips::messages.actions.add_registrant') }}</span>
                        </button>
                    </form>
                </template>
            </div>
        </div>

        <x-ui::button variant="secondary" size="sm" :href="route('content.trips.registrants.export', $trip)">
            {{ __('trips::messages.actions.export_excel') }}
        </x-ui::button>
    </div>

    <div class="space-y-2">
        @forelse ($registrants as $reg)
            @php
                $isPaid = $reg->payment !== null && $reg->payment->status === \App\Modules\Billing\Enums\PaymentStatus::Confirmed;
                $phone = $reg->player->guardian?->phone;
                $waUrl = filled($phone) ? \App\Modules\Shared\Support\WhatsAppLink::url((string) $phone) : null;
            @endphp
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border-subtle p-2.5 text-xs">
                <div>
                    <div class="font-bold text-text-primary">{{ $reg->player->name }}</div>
                    <div class="text-text-secondary">
                        {{ $reg->registered_at->format('Y-m-d') }} · {{ $reg->source->label() }}
                        @if ($waUrl)
                            · <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="text-brand-primary underline" dir="ltr">{{ $phone }}</a>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    @if ($reg->status->value === 'cancelled')
                        <x-ui::badge variant="neutral">{{ $reg->status->label() }}</x-ui::badge>
                    @elseif ($isPaid)
                        <x-ui::badge variant="success">{{ __('trips::messages.payment.paid') }} ({{ __("billing::messages.methods.{$reg->payment->method->value}") }})</x-ui::badge>
                    @else
                        <x-ui::badge variant="warning">{{ __('trips::messages.payment.unpaid') }}</x-ui::badge>
                        <form method="POST" action="{{ route('content.trips.registrants.destroy', [$trip, $reg]) }}">
                            @csrf
                            @method('DELETE')
                            <x-ui::button type="submit" variant="ghost" size="sm">{{ __('trips::messages.actions.cancel_registration') }}</x-ui::button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="py-4 text-center text-xs text-text-secondary">{{ __('trips::messages.meta.no_registrants') }}</p>
        @endforelse
    </div>
</x-ui::card>
