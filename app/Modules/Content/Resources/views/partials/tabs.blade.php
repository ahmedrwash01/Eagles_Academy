@props(['tabs', 'activeTab'])

<div class="flex flex-wrap items-center gap-2 border-b border-line pb-3 mb-6">
    @foreach ($tabs as $tab)
        @php
            $isActive = $tab->key() === $activeTab;
            $badge = $tab->badge();
        @endphp
        <a
            href="{{ route($tab->routeName()) }}"
            @class([
                'inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition',
                'bg-brand text-on-brand shadow-xs' => $isActive,
                'bg-surface-muted text-content-secondary hover:text-content' => ! $isActive,
            ])
        >
            <span>{{ __($tab->labelKey()) }}</span>
            @if ($badge !== null)
                <span @class([
                    'inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-bold',
                    'bg-white/20 text-white' => $isActive,
                    'bg-brand-soft text-brand-deep' => ! $isActive,
                ])>
                    {{ $badge }}
                </span>
            @endif
        </a>
    @endforeach
</div>
