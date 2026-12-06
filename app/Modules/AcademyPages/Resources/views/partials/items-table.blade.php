@props(['definition', 'section'])

@php $schema = $definition->itemSchema(); @endphp

<x-ui::card>
    <div class="mb-3 flex items-center justify-between">
        <h3 class="text-base font-bold text-content">{{ __('academy-pages::messages.sections.'.$definition->key()) }}</h3>
        @if ($schema)
            <x-ui::button variant="primary" size="sm" :href="route('academy.items.create', $section)">
                {{ __('academy-pages::messages.actions.add_item', ['item' => __($schema->itemLabelKey)]) }}
            </x-ui::button>
        @endif
    </div>

    <div class="space-y-2">
        @forelse ($section->items as $item)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-control border border-divider bg-surface p-3 text-sm">
                <div class="flex min-w-0 items-center gap-3">
                    @if ($item->imageUrl())
                        <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}" class="h-10 w-10 rounded-control border border-divider object-cover">
                    @endif
                    <div class="min-w-0">
                        <div class="truncate font-bold text-content">{{ $item->title }}</div>
                        @if ($item->subtitle)
                            <div class="truncate text-xs text-content-secondary">{{ $item->subtitle }}</div>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-1.5">
                    <form method="POST" action="{{ route('academy.items.move', [$section, $item]) }}">@csrf<input type="hidden" name="direction" value="up"><x-ui::button type="submit" variant="ghost" size="sm">↑</x-ui::button></form>
                    <form method="POST" action="{{ route('academy.items.move', [$section, $item]) }}">@csrf<input type="hidden" name="direction" value="down"><x-ui::button type="submit" variant="ghost" size="sm">↓</x-ui::button></form>
                    <x-ui::button variant="outline" size="sm" :href="route('academy.items.edit', [$section, $item])">{{ __('academy-pages::messages.actions.edit') }}</x-ui::button>
                    <form method="POST" action="{{ route('academy.items.destroy', [$section, $item]) }}">@csrf @method('DELETE')<x-ui::button type="submit" variant="danger-outline" size="sm">{{ __('academy-pages::messages.actions.delete') }}</x-ui::button></form>
                </div>
            </div>
        @empty
            <p class="py-4 text-center text-xs text-content-secondary">{{ __('academy-pages::messages.meta.no_items') }}</p>
        @endforelse
    </div>
</x-ui::card>
