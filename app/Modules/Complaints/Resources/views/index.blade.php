<x-layout::app :title="__('content::messages.page_title')">
    <x-ui::page-header
        :title="__('content::messages.page_title')"
        :subtitle="__('content::messages.page_subtitle')"
    >
        <x-slot:actions>
            @if ($canOpenAcademyPages)
                <x-ui::button variant="secondary" :href="route('academy-pages.index')">
                    {{ __('content::messages.open_academy_pages') }}
                </x-ui::button>
            @endif
        </x-slot:actions>
    </x-ui::page-header>

    @include('content::partials.tabs', ['tabs' => $tabs, 'activeTab' => $activeTab])

    @if (session('status'))
        <x-ui::alert variant="success" class="mb-4">{{ session('status') }}</x-ui::alert>
    @endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach (['new', 'in_progress', 'resolved', 'all'] as $pill)
                @php
                    $isCurrent = $filters['status'] === $pill;
                    $query = array_filter(['status' => $pill, 'type' => $filters['type'], 'category_id' => $filters['category_id'], 'search' => $filters['search']]);
                @endphp
                <a
                    href="{{ route('content.complaints.index', $query) }}"
                    @class([
                        'inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition',
                        'bg-brand-primary text-white' => $isCurrent,
                        'bg-surface-elevated text-text-secondary hover:bg-surface-muted' => ! $isCurrent,
                    ])
                >
                    <span>{{ __('complaints::messages.statuses.'.$pill) }}</span>
                    <span class="opacity-80">({{ $statusCounts[$pill] ?? 0 }})</span>
                </a>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @include('complaints::partials.log-modal', ['types' => $types, 'categories' => $activeCategories])
            @include('complaints::partials.categories-panel', ['categories' => $categories])
        </div>
    </div>

    <form method="GET" action="{{ route('content.complaints.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
        <select name="type" class="rounded-lg border border-border-default bg-surface-base px-3 py-1.5 text-sm text-text-primary">
            <option value="">{{ __('complaints::messages.filters.all_types') }}</option>
            @foreach ($types as $type)
                <option value="{{ $type->value }}" @selected($filters['type'] === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        <select name="category_id" class="rounded-lg border border-border-default bg-surface-base px-3 py-1.5 text-sm text-text-primary">
            <option value="">{{ __('complaints::messages.filters.all_categories') }}</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected($filters['category_id'] === $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <input
            type="text"
            name="search"
            value="{{ $filters['search'] }}"
            placeholder="{{ __('complaints::messages.filters.search_placeholder') }}"
            class="w-64 rounded-lg border border-border-default bg-surface-base px-3 py-1.5 text-sm text-text-primary"
        >
        <x-ui::button type="submit" variant="secondary" size="sm">{{ __('complaints::messages.actions.search') }}</x-ui::button>
    </form>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-6 space-y-3">
            @include('complaints::partials.list', ['complaints' => $complaints, 'filters' => $filters, 'selected' => $selected])
        </div>
        <div class="lg:col-span-6">
            @include('complaints::partials.detail-panel', ['selected' => $selected, 'statuses' => $statuses, 'whatsappUrl' => $whatsappUrl])
        </div>
    </div>
</x-layout::app>
