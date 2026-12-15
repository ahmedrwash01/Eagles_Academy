@props(['event'])

@php
    $isEdit = $event !== null;
    $action = $isEdit ? route('content.forum.update', $event) : route('content.forum.store');
@endphp

<x-ui::card x-data="{ lang: 'ar' }">
    <div class="mb-4 flex items-center justify-between border-b border-border-subtle pb-3">
        <h2 class="text-base font-bold text-text-primary">{{ $isEdit ? $event->title : __('forum::messages.actions.new_event') }}</h2>
        <div class="flex items-center gap-2">
            <button type="button" @click="lang = 'ar'" :class="lang === 'ar' ? 'bg-brand-primary text-white' : 'bg-surface-elevated text-text-secondary'" class="rounded px-2.5 py-1 text-xs font-semibold">{{ __('forum::messages.fields.ar_tab') }}</button>
            <button type="button" @click="lang = 'en'" :class="lang === 'en' ? 'bg-brand-primary text-white' : 'bg-surface-elevated text-text-secondary'" class="rounded px-2.5 py-1 text-xs font-semibold">{{ __('forum::messages.fields.en_tab') }}</button>
        </div>
    </div>

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" novalidate class="space-y-3">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div x-show="lang === 'ar'" class="space-y-3">
            <x-ui::field :label="__('forum::messages.fields.title_ar')" :error="$errors->first('title_ar')" required>
                <x-ui::input name="title_ar" :value="old('title_ar', $event?->title_ar)" required />
            </x-ui::field>
            <x-ui::field :label="__('forum::messages.fields.location_ar')" :error="$errors->first('location_ar')" required>
                <x-ui::input name="location_ar" :value="old('location_ar', $event?->location_ar)" required />
            </x-ui::field>
            <x-ui::field :label="__('forum::messages.fields.description_ar')" :error="$errors->first('description_ar')" required>
                <x-ui::textarea name="description_ar" rows="3" required>{{ old('description_ar', $event?->description_ar) }}</x-ui::textarea>
            </x-ui::field>
        </div>

        <div x-show="lang === 'en'" x-cloak class="space-y-3">
            <x-ui::field :label="__('forum::messages.fields.title_en')" :error="$errors->first('title_en')">
                <x-ui::input name="title_en" :value="old('title_en', $event?->title_en)" dir="ltr" />
            </x-ui::field>
            <x-ui::field :label="__('forum::messages.fields.location_en')" :error="$errors->first('location_en')">
                <x-ui::input name="location_en" :value="old('location_en', $event?->location_en)" dir="ltr" />
            </x-ui::field>
            <x-ui::field :label="__('forum::messages.fields.description_en')" :error="$errors->first('description_en')">
                <x-ui::textarea name="description_en" rows="3" dir="ltr">{{ old('description_en', $event?->description_en) }}</x-ui::textarea>
            </x-ui::field>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <x-ui::field :label="__('forum::messages.fields.starts_at')" :error="$errors->first('starts_at')" required>
                <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $event?->starts_at?->format('Y-m-d\TH:i')) }}" required class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
            </x-ui::field>
            <x-ui::field :label="__('forum::messages.fields.ends_at')" :error="$errors->first('ends_at')">
                <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $event?->ends_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
            </x-ui::field>
        </div>

        <x-ui::field :label="__('forum::messages.fields.cover_image')" :error="$errors->first('cover_image')">
            <x-ui::image-upload
                name="cover_image"
                :preview="$event?->cover_image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($event->cover_image_path) : ''"
                :button-label="app()->getLocale() === 'ar' ? 'اختيار صورة الغلاف' : 'Choose cover image'"
            />
        </x-ui::field>

        <label class="flex items-center gap-2 text-sm text-text-primary">
            <input type="checkbox" name="notify_on_publish" value="1" @checked(old('notify_on_publish', $event?->notify_on_publish))>
            <span>{{ __('forum::messages.fields.notify_on_publish') }}</span>
        </label>

        @if ($errors->any())
            <x-ui::alert variant="danger">
                <ul class="list-disc space-y-1 ps-4 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui::alert>
        @endif

        <input type="hidden" name="status" x-ref="statusInput" value="{{ old('status', $event?->status->value ?? 'draft') }}">

        <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
            <x-ui::button type="submit" x-on:click="$refs.statusInput.value = 'draft'" variant="secondary" size="sm">{{ __('forum::messages.actions.save_draft') }}</x-ui::button>
            <x-ui::button type="submit" x-on:click="$refs.statusInput.value = 'published'" variant="primary" size="sm">{{ __('forum::messages.actions.publish') }}</x-ui::button>
        </div>
    </form>

    @if ($isEdit)
        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-border-subtle pt-3">
            @if ($event->status->value === 'published')
                <form method="POST" action="{{ route('content.forum.unpublish', $event) }}">@csrf<x-ui::button type="submit" variant="ghost" size="sm">{{ __('forum::messages.actions.unpublish') }}</x-ui::button></form>
            @endif
            @if ($event->status->value !== 'cancelled')
                <form method="POST" action="{{ route('content.forum.cancel', $event) }}">@csrf<x-ui::button type="submit" variant="warning" size="sm">{{ __('forum::messages.actions.cancel_event') }}</x-ui::button></form>
            @endif
            <form method="POST" action="{{ route('content.forum.destroy', $event) }}">@csrf @method('DELETE')<x-ui::button type="submit" variant="danger" size="sm">{{ __('forum::messages.actions.delete') }}</x-ui::button></form>
        </div>
    @endif
</x-ui::card>
