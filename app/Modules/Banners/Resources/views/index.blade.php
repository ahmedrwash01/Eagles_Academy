<x-layout::app :title="__('banners::messages.page_title')">
    <x-ui::page-header :title="__('banners::messages.page_title')" :subtitle="__('banners::messages.page_subtitle')">
        <x-slot:actions>
            <x-ui::button variant="primary" :href="route('banners.index', ['new' => 1])">{{ __('banners::messages.actions.new_banner') }}</x-ui::button>
        </x-slot:actions>
    </x-ui::page-header>

    @if (session('status'))
        <x-ui::alert variant="success" class="mb-4">{{ session('status') }}</x-ui::alert>
    @endif
    @if (session('error'))
        <x-ui::alert variant="danger" class="mb-4">{{ session('error') }}</x-ui::alert>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach (['all', 'shown_now', 'scheduled', 'stopped', 'ended'] as $pill)
            @php $isCurrent = $stateFilter === $pill; @endphp
            <a href="{{ route('banners.index', ['state' => $pill]) }}"
                @class([
                    'inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition',
                    'border-brand bg-brand text-on-brand' => $isCurrent,
                    'border-line bg-surface text-content-secondary hover:bg-surface-muted' => ! $isCurrent,
                ])>
                <span>{{ __('banners::messages.states.'.$pill) }}</span>
                <span class="opacity-80">({{ $counts[$pill] ?? 0 }})</span>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="{{ ($creating || $selected) ? 'lg:col-span-6' : 'lg:col-span-12' }} space-y-3">
            @forelse ($banners as $banner)
                @include('banners::partials.list-row', ['banner' => $banner, 'stateFilter' => $stateFilter, 'isSelected' => $selected?->id === $banner->id])
            @empty
                <x-ui::card><p class="py-8 text-center text-sm text-content-secondary">{{ __('banners::messages.meta.empty') }}</p></x-ui::card>
            @endforelse
        </div>

        @if ($creating || $selected)
            <div class="lg:col-span-6 space-y-4">
                @include('banners::partials.editor', ['banner' => $selected, 'targets' => $targets, 'audiences' => $audiences, 'screens' => $screens, 'targetOptions' => $targetOptions])
                @if ($selected)
                    @include('banners::partials.ad-payment-card', ['banner' => $selected])
                    @include('banners::partials.phone-preview', ['banner' => $selected])
                @endif
            </div>
        @endif
    </div>
</x-layout::app>
