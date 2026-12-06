@props(['banner'])

<x-ui::card>
    <h3 class="mb-3 text-sm font-bold text-content">{{ __('banners::messages.meta.preview_title') }}</h3>
    <div class="mx-auto max-w-sm rounded-2xl border border-line bg-surface-muted p-3 shadow-sm">
        <div class="relative overflow-hidden rounded-xl">
            <img src="{{ $banner->imageUrl() }}" alt="{{ $banner->title }}" class="aspect-[2/1] w-full object-cover">
            @if ($banner->advertiser)
                <span class="absolute top-2 start-2 rounded bg-black/70 px-2 py-0.5 text-[10px] font-bold text-white">{{ __('banners::messages.meta.ad_tag') }}</span>
            @endif
        </div>
        <div class="mt-2 space-y-0.5">
            <div class="text-sm font-bold text-content">{{ $banner->title }}</div>
            <div class="text-xs text-content-secondary">{{ $banner->subtitle }}</div>
        </div>
        <div class="mt-2 flex justify-center gap-1">
            <span class="h-1.5 w-4 rounded-full bg-brand"></span>
            <span class="h-1.5 w-1.5 rounded-full bg-line"></span>
            <span class="h-1.5 w-1.5 rounded-full bg-line"></span>
        </div>
    </div>
    <div class="mt-3 flex items-center justify-center gap-4 text-xs text-content-muted">
        <span>{{ __('banners::messages.meta.views', ['count' => $banner->views_count]) }}</span>
        <span>{{ __('banners::messages.meta.clicks', ['count' => $banner->clicks_count]) }}</span>
    </div>
</x-ui::card>
