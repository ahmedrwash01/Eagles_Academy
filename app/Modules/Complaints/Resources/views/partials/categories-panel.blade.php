@props(['categories'])

<div x-data="{ open: @js(request()->boolean('categories')) }">
    <x-ui::button type="button" variant="secondary" size="sm" @click="open = true">
        {{ __('complaints::messages.actions.manage_categories') }}
    </x-ui::button>

    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="open = false">
        <div class="w-full max-w-xl rounded-xl bg-surface-base p-6 shadow-xl border border-border-subtle max-h-[85vh] overflow-y-auto" @click.outside="open = false">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-bold text-text-primary">{{ __('complaints::messages.actions.manage_categories') }}</h2>
                <button type="button" class="text-sm text-text-secondary" @click="open = false">{{ __('complaints::messages.actions.close') }}</button>
            </div>

            <form method="POST" action="{{ route('content.complaint-categories.store') }}" class="mb-5 grid grid-cols-1 gap-2 sm:grid-cols-3">
                @csrf
                <x-ui::input name="name_ar" :placeholder="__('complaints::messages.fields.name_ar')" required />
                <x-ui::input name="name_en" :placeholder="__('complaints::messages.fields.name_en')" required dir="ltr" />
                <x-ui::button type="submit" variant="primary" size="sm">{{ __('complaints::messages.actions.add_category') }}</x-ui::button>
            </form>

            <div class="space-y-2">
                @foreach ($categories as $category)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border-subtle p-2.5">
                        <form method="POST" action="{{ route('content.complaint-categories.update', $category) }}" class="flex flex-1 flex-wrap items-center gap-2">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name_ar" value="{{ $category->name_ar }}" class="w-32 rounded border border-border-default bg-surface-base px-2 py-1 text-xs" required>
                            <input type="text" name="name_en" value="{{ $category->name_en }}" class="w-32 rounded border border-border-default bg-surface-base px-2 py-1 text-xs" dir="ltr" required>
                            <x-ui::button type="submit" variant="secondary" size="sm">{{ __('complaints::messages.actions.save') }}</x-ui::button>
                        </form>
                        <form method="POST" action="{{ route('content.complaint-categories.archive', $category) }}">
                            @csrf
                            <x-ui::button type="submit" variant="ghost" size="sm">
                                {{ $category->archived_at ? __('complaints::messages.actions.restore') : __('complaints::messages.actions.archive') }}
                            </x-ui::button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
