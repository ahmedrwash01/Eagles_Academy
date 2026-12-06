@props(['competition', 'results', 'nextMatch'])

<x-ui::card>
    <h3 class="mb-2 text-base font-bold text-text-primary">{{ __('tournaments::messages.sections.next_match') }}</h3>
    @if ($nextMatch)
        <p class="mb-4 rounded-lg bg-surface-elevated p-3 text-sm">
            <span class="font-bold">{{ $nextMatch->team?->name }}</span> vs <span class="font-bold">{{ $nextMatch->opponentLabel() }}</span>
            · {{ $nextMatch->kickoff_at->format('Y-m-d H:i') }}
            @if ($nextMatch->pitch) · {{ $nextMatch->pitch->name }} @endif
        </p>
    @else
        <p class="mb-4 text-xs text-text-secondary">{{ __('tournaments::messages.meta.no_next_match') }}</p>
    @endif

    <h3 class="mb-2 text-base font-bold text-text-primary">{{ __('tournaments::messages.sections.results') }}</h3>
    <div class="space-y-2">
        @forelse ($results as $fixture)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border-subtle p-2.5 text-xs">
                <div>
                    <span class="font-bold">{{ $fixture->team?->name }}</span> vs <span class="font-bold">{{ $fixture->opponentLabel() }}</span>
                    <span class="text-text-muted">· {{ $fixture->kickoff_at->format('Y-m-d H:i') }}</span>
                </div>
                @if ($fixture->cancelled_at === null && ! $fixture->kickoff_at->isFuture())
                    <form method="POST" action="{{ route('content.tournaments.results.update', [$competition, $fixture]) }}" class="flex items-center gap-1.5">
                        @csrf
                        @method('PUT')
                        <input type="number" min="0" max="99" name="our_score" value="{{ $fixture->our_score }}" class="w-12 rounded border border-border-default px-1 py-1 text-center">
                        <span>-</span>
                        <input type="number" min="0" max="99" name="opponent_score" value="{{ $fixture->opponent_score }}" class="w-12 rounded border border-border-default px-1 py-1 text-center">
                        <x-ui::button type="submit" variant="secondary" size="sm">{{ __('tournaments::messages.actions.record_result') }}</x-ui::button>
                    </form>
                @elseif ($fixture->result_recorded_at)
                    <span class="font-bold">{{ $fixture->our_score }} - {{ $fixture->opponent_score }}</span>
                @endif
            </div>
        @empty
            <p class="text-xs text-text-secondary">{{ __('tournaments::messages.meta.no_results') }}</p>
        @endforelse
    </div>
</x-ui::card>
