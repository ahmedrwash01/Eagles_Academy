@props(['post', 'filters', 'selected' => false])

@php
    $statusBadge = match ($post->status->value) {
        'published' => 'success',
        'scheduled' => 'warning',
        default => 'neutral',
    };
@endphp

<x-ui::card @class(['ring-2 ring-brand-primary' => $selected])>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex gap-3 min-w-0">
            @if ($post->imageUrl())
                <img
                    src="{{ $post->imageUrl() }}"
                    alt="{{ $post->title }}"
                    class="h-16 w-24 shrink-0 rounded-lg object-cover border border-border-subtle"
                >
            @endif
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui::badge :variant="$statusBadge">{{ $post->status->label() }}</x-ui::badge>
                    <x-ui::badge variant="info">{{ $post->category->label() }}</x-ui::badge>
                    @if ($post->notified_at !== null)
                        <x-ui::badge variant="neutral">{{ __('content::messages.meta.notified') }}</x-ui::badge>
                    @endif
                </div>
                <h3 class="text-base font-bold text-text-primary truncate">{{ $post->title }}</h3>
                <p class="text-xs text-text-secondary line-clamp-2">{!! \App\Modules\Shared\Support\Format::nl2br(\Illuminate\Support\Str::limit($post->body, 140)) !!}</p>
                <div class="flex flex-wrap items-center gap-3 text-xs text-text-muted pt-1">
                    @if ($post->published_at)
                        <span>{{ $post->published_at->format('Y-m-d H:i') }}</span>
                    @endif
                    <span>{{ __('content::messages.meta.views', ['count' => $post->views_count]) }}</span>
                    @if ($post->author)
                        <span>{{ $post->author->name }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <x-ui::button
                variant="secondary"
                size="sm"
                :href="route('content.news.index', array_filter([...$filters, 'post' => $post->id]))"
            >
                {{ __('content::messages.actions.edit') }}
            </x-ui::button>

            @if ($post->status->value === 'published')
                <form method="POST" action="{{ route('content.news.unpublish', $post) }}">
                    @csrf
                    <x-ui::button type="submit" variant="ghost" size="sm">
                        {{ __('content::messages.actions.unpublish') }}
                    </x-ui::button>
                </form>
            @endif

            @include('content::news.partials.delete-modal', ['post' => $post])
        </div>
    </div>
</x-ui::card>
