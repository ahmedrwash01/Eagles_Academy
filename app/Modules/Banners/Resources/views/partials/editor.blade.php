@props(['banner', 'targets', 'audiences', 'screens', 'targetOptions'])

@php
    $isEdit = $banner !== null;
    $action = $isEdit ? route('banners.update', $banner) : route('banners.store');
@endphp

<x-ui::card>
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-3">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <x-ui::field :label="__('banners::messages.fields.image')" :error="$errors->first('image')" :required="! $isEdit">
            <x-ui::image-upload
                name="image"
                :preview="$banner?->image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image_path) : ''"
                :button-label="app()->getLocale() === 'ar' ? 'اختيار صورة البانر' : 'Choose banner image'"
            />
        </x-ui::field>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <x-ui::field :label="__('banners::messages.fields.title_ar')" :error="$errors->first('title_ar')" required>
                <x-ui::input name="title_ar" :value="old('title_ar', $banner?->title_ar)" required />
            </x-ui::field>
            <x-ui::field :label="__('banners::messages.fields.title_en')" :error="$errors->first('title_en')">
                <x-ui::input name="title_en" :value="old('title_en', $banner?->title_en)" dir="ltr" />
            </x-ui::field>
            <x-ui::field :label="__('banners::messages.fields.subtitle_ar')" :error="$errors->first('subtitle_ar')" required>
                <x-ui::input name="subtitle_ar" :value="old('subtitle_ar', $banner?->subtitle_ar)" required />
            </x-ui::field>
            <x-ui::field :label="__('banners::messages.fields.subtitle_en')" :error="$errors->first('subtitle_en')">
                <x-ui::input name="subtitle_en" :value="old('subtitle_en', $banner?->subtitle_en)" dir="ltr" />
            </x-ui::field>
        </div>

        @include('banners::partials.target-picker', ['banner' => $banner, 'targets' => $targets, 'screens' => $screens, 'targetOptions' => $targetOptions])

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <x-ui::field :label="__('banners::messages.fields.audience')" required>
                <select name="audience" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                    @foreach ($audiences as $aud)
                        <option value="{{ $aud->value }}" @selected(old('audience', $banner?->audience->value ?? 'all') === $aud->value)>{{ $aud->label() }}</option>
                    @endforeach
                </select>
            </x-ui::field>
            <x-ui::field :label="__('banners::messages.fields.starts_on')" :error="$errors->first('starts_on')" required>
                <input type="date" name="starts_on" value="{{ old('starts_on', $banner?->starts_on?->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
            </x-ui::field>
            <x-ui::field :label="__('banners::messages.fields.ends_on')" :error="$errors->first('ends_on')" required>
                <input type="date" name="ends_on" value="{{ old('ends_on', $banner?->ends_on?->format('Y-m-d') ?? today()->addDays(14)->format('Y-m-d')) }}" required class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
            </x-ui::field>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <x-ui::field :label="__('banners::messages.fields.advertiser')" :error="$errors->first('advertiser')">
                <x-ui::input name="advertiser" :value="old('advertiser', $banner?->advertiser)" />
            </x-ui::field>
            <x-ui::field :label="__('banners::messages.fields.ad_value')" :error="$errors->first('ad_value')">
                <input type="number" step="0.01" min="0" name="ad_value" value="{{ old('ad_value', $banner?->ad_value) }}" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
            </x-ui::field>
        </div>
        <p class="text-xs text-content-muted">{{ __('banners::messages.fields.revenue_note') }}</p>

        <label class="flex items-center gap-2 text-sm text-content">
            <input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $banner?->is_visible ?? true))>
            <span>{{ __('banners::messages.fields.is_visible') }}</span>
        </label>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
            <x-ui::button type="submit" variant="primary" size="sm">{{ __('banners::messages.actions.save_publish') }}</x-ui::button>
            @if ($isEdit)
                <x-ui::button type="submit" form="delete-banner-{{ $banner->id }}" variant="danger-outline" size="sm">{{ __('banners::messages.actions.delete') }}</x-ui::button>
            @endif
        </div>
    </form>

    @if ($isEdit)
        <form id="delete-banner-{{ $banner->id }}" method="POST" action="{{ route('banners.destroy', $banner) }}" class="hidden">@csrf @method('DELETE')</form>
    @endif
</x-ui::card>
