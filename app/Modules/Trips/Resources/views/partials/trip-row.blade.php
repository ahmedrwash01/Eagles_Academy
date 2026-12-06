@props(['trip', 'filters', 'isSelected' => false])

@php
    $used = (int) ($trip->active_registrations_count ?? 0);
    $state = \App\Modules\Trips\Support\TripState::derive($trip, $used);
    $badgeVariant = \App\Modules\Trips\Support\TripState::badgeVariant($state);
@endphp

<a href="{{ route('content.trips.index', array_filter([...$filters, 'item' => $trip->id])) }}" class="block">
    <x-ui::card @class(['transition hover:border-brand-primary', 'ring-2 ring-brand-primary' => $isSelected])>
        <div class="flex items-start gap-3">
            @if ($trip->coverUrl())
                <img src="{{ $trip->coverUrl() }}" alt="{{ $trip->title }}" class="h-16 w-24 shrink-0 rounded-lg object-cover border border-border-subtle">
            @endif
            <div class="min-w-0 flex-1 space-y-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <x-ui::badge :variant="$badgeVariant">{{ __('trips::messages.states.'.$state) }}</x-ui::badge>
                    <span class="text-xs font-semibold text-text-primary">{{ \App\Modules\Shared\Support\Format::money($trip->price) }}</span>
                </div>
                <h3 class="text-base font-bold text-text-primary truncate">{{ $trip->title }}</h3>
                <div class="flex flex-wrap items-center gap-3 text-xs text-text-secondary">
                    <span>{{ $trip->destination }}</span>
                    <span>{{ $trip->starts_on->format('Y-m-d') }}</span>
                    <span>{{ __('trips::messages.meta.seats_ratio', ['used' => $used, 'total' => $trip->seats_total]) }}</span>
                </div>
            </div>
        </div>
    </x-ui::card>
</a>
