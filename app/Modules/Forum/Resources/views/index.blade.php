<x-layout::app :title="__('content::messages.page_title')">
    <x-ui::page-header :title="__('content::messages.page_title')" :subtitle="__('content::messages.page_subtitle')">
        <x-slot:actions>
            @if ($canOpenAcademyPages)
                <x-ui::button variant="secondary" :href="route('academy-pages.index')">{{ __('content::messages.open_academy_pages') }}</x-ui::button>
            @endif
            <x-ui::button variant="primary" :href="route('content.forum.index', ['new' => 1])">{{ __('forum::messages.actions.new_event') }}</x-ui::button>
        </x-slot:actions>
    </x-ui::page-header>

    @include('content::partials.tabs', ['tabs' => $tabs, 'activeTab' => $activeTab])

    @if (session('status'))
        <x-ui::alert variant="success" class="mb-4">{{ session('status') }}</x-ui::alert>
    @endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach (['upcoming', 'past', 'draft', 'cancelled'] as $pill)
                @php $isCurrent = $filters['filter'] === $pill; @endphp
                <a href="{{ route('content.forum.index', array_filter(['filter' => $pill, 'search' => $filters['search']])) }}"
                    @class([
                        'inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition',
                        'bg-brand-primary text-white' => $isCurrent,
                        'bg-surface-elevated text-text-secondary hover:bg-surface-muted' => ! $isCurrent,
                    ])>
                    <span>{{ __('forum::messages.filters.'.$pill) }}</span>
                    <span class="opacity-80">({{ $counts[$pill] ?? 0 }})</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('content.forum.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="filter" value="{{ $filters['filter'] }}">
            <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('forum::messages.filters.search_placeholder') }}" class="w-56 rounded-lg border border-border-default bg-surface-base px-3 py-1.5 text-sm">
            <x-ui::button type="submit" variant="secondary" size="sm">{{ __('forum::messages.filters.search') }}</x-ui::button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-{{ ($creating || $selected) ? '6' : '12' }} space-y-3">
            @forelse ($events as $event)
                @include('forum::partials.event-row', ['event' => $event, 'filters' => $filters, 'isSelected' => $selected?->id === $event->id])
            @empty
                <x-ui::card><p class="py-8 text-center text-sm text-text-secondary">{{ __('forum::messages.meta.empty') }}</p></x-ui::card>
            @endforelse
            <div class="pt-2">{{ $events->links() }}</div>
        </div>

        @if ($creating || $selected)
            <div class="lg:col-span-6">
                @include('forum::partials.event-editor', ['event' => $selected])
            </div>
        @endif
    </div>
</x-layout::app>
