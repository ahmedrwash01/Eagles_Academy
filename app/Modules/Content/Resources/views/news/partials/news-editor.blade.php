@props(['post', 'categories', 'statuses'])

@php
    $isEdit = $post !== null;
    $action = $isEdit ? route('content.news.update', $post) : route('content.news.store');
    $currentStatus = old('status', $post?->status->value ?? 'draft');
    $publishedValue = old('published_at', $post?->published_at?->format('Y-m-d\TH:i'));
@endphp

<x-ui::card>
    <div class="mb-4 flex items-center justify-between border-b border-border-subtle pb-3">
        <h2 class="text-base font-bold text-text-primary">
            {{ $isEdit ? __('content::messages.actions.edit') : __('content::messages.actions.new_post') }}
        </h2>
        <a href="{{ route('content.news.index') }}" class="text-xs font-semibold text-text-secondary hover:text-text-primary">
            {{ __('content::messages.actions.cancel') }}
        </a>
    </div>

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <x-ui::field :label="__('content::messages.fields.title_ar')" :error="$errors->first('title_ar')" required>
            <x-ui::input name="title_ar" :value="old('title_ar', $post?->title_ar)" required maxlength="150" />
        </x-ui::field>

        <x-ui::field :label="__('content::messages.fields.body_ar')" :error="$errors->first('body_ar')" required>
            <x-ui::textarea name="body_ar" rows="4" required maxlength="5000">{{ old('body_ar', $post?->body_ar) }}</x-ui::textarea>
        </x-ui::field>

        <p class="text-xs text-text-muted">{{ __('content::messages.fields.en_hint') }}</p>

        <x-ui::field :label="__('content::messages.fields.title_en')" :error="$errors->first('title_en')">
            <x-ui::input name="title_en" :value="old('title_en', $post?->title_en)" maxlength="150" dir="ltr" />
        </x-ui::field>

        <x-ui::field :label="__('content::messages.fields.body_en')" :error="$errors->first('body_en')">
            <x-ui::textarea name="body_en" rows="3" maxlength="5000" dir="ltr">{{ old('body_en', $post?->body_en) }}</x-ui::textarea>
        </x-ui::field>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <x-ui::field :label="__('content::messages.fields.category')" :error="$errors->first('category')" required>
                <select name="category" class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm text-text-primary">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->value }}" @selected(old('category', $post?->category->value) === $cat->value)>
                            {{ $cat->label() }}
                        </option>
                    @endforeach
                </select>
            </x-ui::field>

            <x-ui::field :label="__('content::messages.fields.status')" :error="$errors->first('status')" required>
                <select name="status" class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm text-text-primary">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($currentStatus === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </x-ui::field>
        </div>

        <x-ui::field :label="__('content::messages.fields.published_at')" :error="$errors->first('published_at')">
            <input
                type="datetime-local"
                name="published_at"
                value="{{ $publishedValue }}"
                class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm text-text-primary"
            >
        </x-ui::field>

        <x-ui::field :label="__('content::messages.fields.image')" :error="$errors->first('image')">
            @if ($post?->imageUrl())
                <div class="mb-2 flex items-center gap-3">
                    <img src="{{ $post->imageUrl() }}" alt="{{ $post->title }}" class="h-14 w-20 rounded object-cover">
                    <label class="inline-flex items-center gap-1.5 text-xs text-status-danger">
                        <input type="checkbox" name="remove_image" value="1">
                        <span>{{ __('content::messages.actions.remove_image') }}</span>
                    </label>
                </div>
            @endif
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-xs text-text-secondary">
        </x-ui::field>

        <label class="flex items-center gap-2 text-sm text-text-primary">
            <input type="checkbox" name="notify_on_publish" value="1" @checked(old('notify_on_publish', $post?->notify_on_publish))>
            <span>{{ __('content::messages.fields.notify_on_publish') }}</span>
        </label>

        <div class="flex items-center justify-end gap-2 pt-2">
            <x-ui::button type="submit" variant="primary">{{ __('content::messages.actions.save') }}</x-ui::button>
        </div>
    </form>
</x-ui::card>
