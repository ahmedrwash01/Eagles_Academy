@props(['post'])

<div x-data="{ open: false }" class="inline-block">
    <x-ui::button type="button" variant="danger" size="sm" @click="open = true">
        {{ __('content::messages.actions.delete') }}
    </x-ui::button>

    <div
        x-show="open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        @keydown.escape.window="open = false"
    >
        <div class="w-full max-w-md rounded-xl bg-surface-base p-6 shadow-xl border border-border-subtle" @click.outside="open = false">
            <p class="text-sm font-medium text-text-primary">
                {{ __('content::messages.meta.delete_confirm', ['title' => $post->title]) }}
            </p>
            <div class="mt-4 flex justify-end gap-2">
                <x-ui::button type="button" variant="secondary" size="sm" @click="open = false">
                    {{ __('content::messages.actions.cancel') }}
                </x-ui::button>
                <form method="POST" action="{{ route('content.news.destroy', $post) }}">
                    @csrf
                    @method('DELETE')
                    <x-ui::button type="submit" variant="danger" size="sm">
                        {{ __('content::messages.actions.confirm_delete') }}
                    </x-ui::button>
                </form>
            </div>
        </div>
    </div>
</div>
