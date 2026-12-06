@props(['groups', 'selectedKey'])

<x-ui::card>
    <div class="space-y-4">
        @foreach (['header', 'sections', 'footer'] as $group)
            <div>
                <h3 class="mb-2 text-xs font-bold uppercase text-content-muted">{{ __('academy-pages::messages.groups.'.$group) }}</h3>
                <div class="space-y-1">
                    @foreach ($groups[$group] as $entry)
                        @php
                            $def = $entry['definition'];
                            $sec = $entry['section'];
                            $isSelected = $def->key() === $selectedKey;
                        @endphp
                        <a
                            href="{{ route('academy-pages.index', ['section' => $def->key()]) }}"
                            @class([
                                'flex items-center justify-between rounded-control px-3 py-2 text-sm transition',
                                'bg-brand text-on-brand font-semibold' => $isSelected,
                                'text-content hover:bg-surface-muted' => ! $isSelected && $sec->is_visible,
                                'text-content-secondary opacity-60 hover:bg-surface-muted' => ! $isSelected && ! $sec->is_visible,
                            ])
                        >
                            <span>{{ __('academy-pages::messages.sections.'.$def->key()) }}</span>
                            <span class="text-xs opacity-80">
                                {{ $entry['count'] !== null ? $entry['count'] : __('academy-pages::messages.types.'.$def->type()) }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</x-ui::card>
