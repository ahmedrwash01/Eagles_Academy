@props(['event', 'filters', 'isSelected' => false])

@php
    $badgeVariant = match ($event->status->value) {
        'published' => 'success',
        'cancelled' => 'danger',
        default => 'neutral',
    };
@endphp

<a href="{{ route('content.forum.index', array_filter([...$filters, 'item' => $event->id])) }}" class="block">
    <x-ui::card @class(['transition hover:border-brand-primary', 'ring-2 ring-brand-primary' => $isSelected])>
        <div class="flex items-start gap-3">
            @if ($event->coverUrl())
                <img src="{{ $event->coverUrl() }}" alt="{{ $event->title }}" class="h-16 w-24 shrink-0 rounded-lg object-cover border border-border-subtle">
            @endif
            <div class="min-w-0 flex-1 space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <x-ui::badge :variant="$badgeVariant">{{ $event->status->label() }}</x-ui::badge>
                    <span class="text-xs text-text-muted">{{ $event->starts_at->format('Y-m-d H:i') }}</span>
                </div>
                <h3 class="text-base font-bold text-text-primary truncate">{{ $event->title }}</h3>
                <p class="text-xs text-text-secondary truncate">{{ $event->location }}</p>
            </div>
        </div>
    </x-ui::card>
</a>
