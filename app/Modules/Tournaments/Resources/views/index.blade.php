<x-layout::app :title="__('content::messages.page_title')">
    <x-ui::page-header :title="__('content::messages.page_title')" :subtitle="__('content::messages.page_subtitle')">
        <x-slot:actions>
            @if ($canOpenAcademyPages)
                <x-ui::button variant="secondary" :href="route('academy-pages.index')">{{ __('content::messages.open_academy_pages') }}</x-ui::button>
            @endif
            <x-ui::button variant="primary" :href="route('content.tournaments.index', ['new' => 1])">{{ __('tournaments::messages.actions.new_competition') }}</x-ui::button>
        </x-slot:actions>
    </x-ui::page-header>

    @include('content::partials.tabs', ['tabs' => $tabs, 'activeTab' => $activeTab])

    @if (session('status'))
        <x-ui::alert variant="success" class="mb-4">{{ session('status') }}</x-ui::alert>
    @endif
    @if (session('error'))
        <x-ui::alert variant="danger" class="mb-4">{{ session('error') }}</x-ui::alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-4 space-y-2">
            @forelse ($competitions as $comp)
                <a href="{{ route('content.tournaments.index', ['item' => $comp->id]) }}" class="block">
                    <x-ui::card @class(['transition hover:border-brand-primary', 'ring-2 ring-brand-primary' => $selected?->id === $comp->id])>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-text-primary">{{ $comp->name }}</span>
                            <x-ui::badge :variant="$comp->status === 'active' ? 'success' : 'neutral'">{{ __('tournaments::messages.statuses.'.$comp->status) }}</x-ui::badge>
                        </div>
                        <div class="mt-1 flex items-center gap-2 text-xs text-text-secondary">
                            @if ($comp->season)<span>{{ $comp->season }}</span>@endif
                            <span>{{ $comp->is_published ? __('tournaments::messages.meta.published') : __('tournaments::messages.meta.hidden') }}</span>
                        </div>
                    </x-ui::card>
                </a>
            @empty
                <x-ui::card><p class="py-6 text-center text-sm text-text-secondary">{{ __('tournaments::messages.meta.empty') }}</p></x-ui::card>
            @endforelse
        </div>

        <div class="lg:col-span-8 space-y-4">
            @include('tournaments::partials.competition-details', ['competition' => $selected, 'teams' => $teams])
            @if ($selected)
                @include('tournaments::partials.standings', ['competition' => $selected, 'standings' => $standings, 'teams' => $teams])
                @include('tournaments::partials.results', ['competition' => $selected, 'results' => $results, 'nextMatch' => $nextMatch])
                @include('tournaments::partials.transfers', ['competition' => $selected])
            @endif
        </div>
    </div>
</x-layout::app>
