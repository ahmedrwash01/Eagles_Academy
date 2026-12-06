@props(['complaints', 'filters', 'selected'])

@forelse ($complaints as $item)
    @php
        $isSelected = $selected?->id === $item->id;
        $statusVariant = match ($item->status->value) {
            'new' => 'danger',
            'in_progress' => 'warning',
            default => 'success',
        };
        $linkQuery = array_filter([...$filters, 'complaint' => $item->id]);
    @endphp
    <a href="{{ route('content.complaints.index', $linkQuery) }}" class="block">
        <x-ui::card @class(['transition hover:border-brand-primary', 'ring-2 ring-brand-primary' => $isSelected])>
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-bold text-text-muted">{{ $item->reference }}</span>
                        <x-ui::badge :variant="$statusVariant">{{ __('complaints::messages.statuses.'.$item->status->value) }}</x-ui::badge>
                        <x-ui::badge variant="info">{{ $item->type->label() }}</x-ui::badge>
                        @if ($item->category)
                            <x-ui::badge variant="neutral">{{ $item->category->name }}</x-ui::badge>
                        @endif
                    </div>
                    <h3 class="text-sm font-bold text-text-primary truncate">{{ $item->subject }}</h3>
                    <div class="flex flex-wrap items-center gap-3 text-xs text-text-secondary">
                        <span>{{ $item->guardian?->name ?? __('complaints::messages.meta.no_guardian') }}</span>
                        @if ($item->player)
                            <span>{{ $item->player->name }}</span>
                        @endif
                        <span>{{ $item->source->label() }}</span>
                    </div>
                </div>
                <span class="shrink-0 text-xs text-text-muted">{{ $item->created_at?->diffForHumans() }}</span>
            </div>
        </x-ui::card>
    </a>
@empty
    <x-ui::card>
        <p class="py-8 text-center text-sm text-text-secondary">{{ __('complaints::messages.meta.empty') }}</p>
    </x-ui::card>
@endforelse

<div class="pt-2">
    {{ $complaints->links() }}
</div>
