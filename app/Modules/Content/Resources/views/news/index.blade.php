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
            <x-ui::button variant="primary" :href="route('content.news.index', array_filter([...$filters, 'new' => 1]))">
                {{ __('content::messages.actions.new_post') }}
            </x-ui::button>
        </x-slot:actions>
    </x-ui::page-header>

    @include('content::partials.tabs', ['tabs' => $tabs, 'activeTab' => $activeTab])

    @if (session('status'))
        <x-ui::alert variant="success" class="mb-4">{{ session('status') }}</x-ui::alert>
    @endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach (['all', 'published', 'scheduled', 'draft'] as $pill)
                @php
                    $isCurrent = ($filters['status'] ?? 'all') === $pill || ($pill === 'all' && $filters['status'] === null);
                    $query = array_filter(['status' => $pill === 'all' ? null : $pill, 'category' => $filters['category'], 'search' => $filters['search']]);
                @endphp
                <a
                    href="{{ route('content.news.index', $query) }}"
                    @class([
                        'inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition',
                        'bg-brand-primary text-white' => $isCurrent,
                        'bg-surface-elevated text-text-secondary hover:bg-surface-muted' => ! $isCurrent,
                    ])
                >
                    <span>{{ __('content::messages.statuses.'.$pill) }}</span>
                    <span class="opacity-80">({{ $statusCounts[$pill] ?? 0 }})</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('content.news.index') }}" class="flex flex-wrap items-center gap-2">
            @if ($filters['status'])
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            <select name="category" class="rounded-lg border border-border-default bg-surface-base px-3 py-1.5 text-sm text-text-primary">
                <option value="">{{ __('content::messages.filters.all_categories') }}</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->value }}" @selected($filters['category'] === $cat->value)>
                        {{ $cat->label() }}
                    </option>
                @endforeach
            </select>
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                placeholder="{{ __('content::messages.filters.search_placeholder') }}"
                class="w-56 rounded-lg border border-border-default bg-surface-base px-3 py-1.5 text-sm text-text-primary"
            >
            <x-ui::button type="submit" variant="secondary" size="sm">{{ __('content::messages.filters.search') }}</x-ui::button>
            @if ($filters['category'] || $filters['search'])
                <x-ui::button variant="ghost" size="sm" :href="route('content.news.index', array_filter(['status' => $filters['status']]))">
                    {{ __('content::messages.filters.reset') }}
                </x-ui::button>
            @endif
        </form>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-{{ ($creating || $editingPost) ? '7' : '12' }} space-y-3">
            @forelse ($posts as $post)
                @include('content::news.partials.news-row', ['post' => $post, 'filters' => $filters, 'selected' => $editingPost?->id === $post->id])
            @empty
                <x-ui::card>
                    <p class="py-8 text-center text-sm text-text-secondary">{{ __('content::messages.meta.empty') }}</p>
                </x-ui::card>
            @endforelse

            <div class="pt-2">
                {{ $posts->links() }}
            </div>
        </div>

        @if ($creating || $editingPost)
            <div class="lg:col-span-5">
                @include('content::news.partials.news-editor', ['post' => $editingPost, 'categories' => $categories, 'statuses' => $statuses])
            </div>
        @endif
    </div>
</x-layout::app>
