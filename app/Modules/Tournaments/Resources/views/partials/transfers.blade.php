@props(['competition'])

<x-ui::card>
    <h3 class="mb-3 text-base font-bold text-text-primary">{{ __('tournaments::messages.sections.transfers') }}</h3>

    <form method="POST" action="{{ route('content.tournaments.transfers.store', $competition) }}" class="mb-4 grid grid-cols-1 gap-2 sm:grid-cols-5">
        @csrf
        <x-ui::input name="player_name" :placeholder="__('tournaments::messages.fields.player_name')" required />
        <x-ui::input name="from_club" :placeholder="__('tournaments::messages.fields.from_club')" required />
        <x-ui::input name="to_club" :placeholder="__('tournaments::messages.fields.to_club')" required />
        <input type="date" name="transferred_on" value="{{ today()->format('Y-m-d') }}" required class="rounded-lg border border-border-default bg-surface-base px-2 py-1.5 text-xs">
        <x-ui::button type="submit" variant="primary" size="sm">{{ __('tournaments::messages.actions.add_transfer') }}</x-ui::button>
    </form>

    <div class="space-y-2">
        @forelse ($competition->transfers as $transfer)
            <div class="flex items-center justify-between gap-2 rounded-lg border border-border-subtle p-2.5 text-xs">
                <div>
                    <span class="font-bold">{{ $transfer->player_name }}</span>:
                    <span>{{ $transfer->from_club }}</span> → <span>{{ $transfer->to_club }}</span>
                    <span class="text-text-muted">· {{ $transfer->transferred_on->format('Y-m-d') }}</span>
                </div>
                <form method="POST" action="{{ route('content.tournaments.transfers.destroy', [$competition, $transfer]) }}">
                    @csrf
                    @method('DELETE')
                    <x-ui::button type="submit" variant="ghost" size="sm">{{ __('tournaments::messages.actions.remove') }}</x-ui::button>
                </form>
            </div>
        @empty
            <p class="text-xs text-text-secondary">{{ __('tournaments::messages.meta.no_transfers') }}</p>
        @endforelse
    </div>
</x-ui::card>
