@props(['banner', 'stateFilter', 'isSelected' => false])

@php $state = \App\Modules\Banners\Support\BannerStateResolver::resolve($banner); @endphp

<x-ui::card @class(['transition hover:border-brand-border', 'ring-2 ring-brand' => $isSelected])>
    <div class="flex items-start justify-between gap-3">
        <a href="{{ route('banners.index', ['state' => $stateFilter, 'banner' => $banner->id]) }}" class="flex min-w-0 flex-1 items-start gap-3">
            <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title }}" class="h-16 w-32 shrink-0 rounded-control border border-divider object-cover">
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <x-ui::badge :variant="$state->badgeVariant()">{{ $state->label() }}</x-ui::badge>
                    @if ($banner->advertiser)
                        <x-ui::badge variant="warning">{{ __('banners::messages.meta.ad_tag') }}</x-ui::badge>
                    @endif
                </div>
                <h3 class="truncate text-sm font-bold text-content">{{ $banner->title }}</h3>
                <p class="truncate text-xs text-content-secondary">{{ $banner->subtitle }}</p>
                <p class="text-xs text-content-muted">
                    @if ($banner->advertiser){{ $banner->advertiser }} · @endif
                    {{ $banner->starts_on->format('Y-m-d') }} → {{ $banner->ends_on->format('Y-m-d') }}
                </p>
            </div>
        </a>
        <div class="flex shrink-0 flex-col gap-1">
            <form method="POST" action="{{ route('banners.move', $banner) }}">@csrf<input type="hidden" name="direction" value="up"><x-ui::button type="submit" variant="ghost" size="sm">↑</x-ui::button></form>
            <form method="POST" action="{{ route('banners.move', $banner) }}">@csrf<input type="hidden" name="direction" value="down"><x-ui::button type="submit" variant="ghost" size="sm">↓</x-ui::button></form>
        </div>
    </div>
</x-ui::card>
