<x-layout::app :title="__('content::messages.page_title')">
    <x-ui::page-header :title="__('content::messages.page_title')" :subtitle="__('content::messages.page_subtitle')">
        <x-slot:actions>
            @if ($canOpenAcademyPages)
                <x-ui::button variant="secondary" :href="route('academy-pages.index')">{{ __('content::messages.open_academy_pages') }}</x-ui::button>
            @endif
            <x-ui::button variant="primary" :href="route('content.trips.index', ['new' => 1])">{{ __('trips::messages.actions.new_trip') }}</x-ui::button>
        </x-slot:actions>
    </x-ui::page-header>

    @include('content::partials.tabs', ['tabs' => $tabs, 'activeTab' => $activeTab])

    @if (session('status'))
        <x-ui::alert variant="success" class="mb-4">{{ session('status') }}</x-ui::alert>
    @endif
    @if (session('error'))
        <x-ui::alert variant="danger" class="mb-4">{{ session('error') }}</x-ui::alert>
    @endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach (['all', 'open', 'upcoming', 'closed', 'cancelled'] as $pill)
                @php $isCurrent = ($filters['filter'] ?? 'all') === $pill || ($pill === 'all' && $filters['filter'] === null); @endphp
                <a href="{{ route('content.trips.index', array_filter(['filter' => $pill === 'all' ? null : $pill, 'search' => $filters['search']])) }}"
                    @class([
                        'inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition',
                        'bg-brand-primary text-white' => $isCurrent,
                        'bg-surface-elevated text-text-secondary hover:bg-surface-muted' => ! $isCurrent,
                    ])>
                    <span>{{ __('trips::messages.filters.'.$pill) }}</span>
                    <span class="opacity-80">({{ $counts[$pill] ?? 0 }})</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('content.trips.index') }}" class="flex items-center gap-2">
            @if ($filters['filter'])
                <input type="hidden" name="filter" value="{{ $filters['filter'] }}">
            @endif
            <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('trips::messages.filters.search_placeholder') }}" class="w-56 rounded-lg border border-border-default bg-surface-base px-3 py-1.5 text-sm">
            <x-ui::button type="submit" variant="secondary" size="sm">{{ __('trips::messages.filters.search') }}</x-ui::button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-{{ ($creating || $selected) ? '6' : '12' }} space-y-3">
            @forelse ($trips as $trip)
                @include('trips::partials.trip-row', ['trip' => $trip, 'filters' => $filters, 'isSelected' => $selected?->id === $trip->id])
            @empty
                <x-ui::card><p class="py-8 text-center text-sm text-text-secondary">{{ __('trips::messages.meta.empty') }}</p></x-ui::card>
            @endforelse
            <div class="pt-2">{{ $trips->links() }}</div>
        </div>

        @if ($creating || $selected)
            <div class="lg:col-span-6 space-y-4">
                @include('trips::partials.trip-editor', ['trip' => $selected])
                @if ($selected)
                    @include('trips::partials.trip-registrants', ['trip' => $selected, 'registrants' => $registrants, 'stats' => $stats])
                @endif
            </div>
        @endif
    </div>
</x-layout::app>
