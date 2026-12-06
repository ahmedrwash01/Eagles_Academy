@props(['types', 'categories'])

<div x-data="{
    open: false,
    query: '',
    items: [],
    guardianId: '',
    players: [],
    async search() {
        if (this.query.trim().length < 2) { this.items = []; return; }
        const res = await fetch(`{{ route('content.guardians.search') }}?q=${encodeURIComponent(this.query)}`);
        const data = await res.json();
        this.items = data.items || [];
    },
    pick(item) {
        this.guardianId = item.id;
        this.query = `${item.name} (${item.phone})`;
        this.players = item.players || [];
        this.items = [];
    }
}">
    <x-ui::button type="button" variant="primary" size="sm" @click="open = true">
        {{ __('complaints::messages.actions.log_complaint') }}
    </x-ui::button>

    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="open = false">
        <div class="w-full max-w-lg rounded-xl bg-surface-base p-6 shadow-xl border border-border-subtle" @click.outside="open = false">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-bold text-text-primary">{{ __('complaints::messages.actions.log_complaint') }}</h2>
                <button type="button" class="text-sm text-text-secondary" @click="open = false">{{ __('complaints::messages.actions.close') }}</button>
            </div>

            <form method="POST" action="{{ route('content.complaints.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-ui::field :label="__('complaints::messages.fields.type')" required>
                        <select name="type" class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </x-ui::field>
                    <x-ui::field :label="__('complaints::messages.fields.category')" required>
                        <select name="category_id" class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </x-ui::field>
                </div>

                <div class="relative">
                    <x-ui::field :label="__('complaints::messages.fields.guardian')">
                        <input type="hidden" name="guardian_id" :value="guardianId">
                        <input
                            type="text"
                            x-model="query"
                            @input.debounce.250ms="search()"
                            placeholder="{{ __('complaints::messages.fields.guardian_search') }}"
                            class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm"
                        >
                    </x-ui::field>
                    <div x-show="items.length > 0" class="absolute z-10 mt-1 max-h-40 w-full overflow-auto rounded-lg border border-border-default bg-surface-base shadow-lg">
                        <template x-for="item in items" :key="item.id">
                            <button type="button" @click="pick(item)" class="block w-full px-3 py-2 text-start text-sm hover:bg-surface-muted">
                                <span x-text="item.name"></span> — <span x-text="item.phone" dir="ltr"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <template x-if="players.length > 0">
                    <x-ui::field :label="__('complaints::messages.fields.player')">
                        <select name="player_id" class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
                            <option value="">—</option>
                            <template x-for="p in players" :key="p.id">
                                <option :value="p.id" x-text="p.name"></option>
                            </template>
                        </select>
                    </x-ui::field>
                </template>

                <x-ui::field :label="__('complaints::messages.fields.subject')" required>
                    <x-ui::input name="subject" required maxlength="200" />
                </x-ui::field>
                <x-ui::field :label="__('complaints::messages.fields.body')" required>
                    <x-ui::textarea name="body" rows="3" required maxlength="3000" />
                </x-ui::field>

                <div class="flex justify-end gap-2 pt-2">
                    <x-ui::button type="submit" variant="primary" size="sm">{{ __('complaints::messages.actions.save') }}</x-ui::button>
                </div>
            </form>
        </div>
    </div>
</div>
