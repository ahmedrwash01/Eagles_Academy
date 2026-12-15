<x-ui::card>
<div x-data="{
    audience: @js(old('audience_type', 'all')),
    teamId: @js(old('team_id', '')),
    selectedPlayers: [],
    playerQ: '',
    playerResults: [],
    sendMode: @js(old('send_mode', 'now')),
    reachCount: 0,
    reachLabel: '',
    confirmOpen: false,
    threshold: @js($largeThreshold),
    async preview() {
        const params = new URLSearchParams({ audience_type: this.audience });
        if (this.audience === 'team' && this.teamId) params.set('team_id', this.teamId);
        if (this.audience === 'players_list') this.selectedPlayers.forEach(p => params.append('player_ids[]', p.id));
        const res = await fetch(`{{ route('notifications.audience-preview') }}?${params.toString()}`);
        if (!res.ok) return;
        const data = await res.json();
        this.reachCount = data.count || 0;
        this.reachLabel = data.label || '';
    },
    async searchPlayers() {
        if (this.playerQ.trim().length < 2) { this.playerResults = []; return; }
        const res = await fetch(`{{ route('pos.customers.search') }}?q=${encodeURIComponent(this.playerQ)}`);
        if (!res.ok) return;
        const data = await res.json();
        this.playerResults = data.players || data.items || [];
    },
    addPlayer(p) {
        if (!this.selectedPlayers.some(x => x.id === p.id)) {
            this.selectedPlayers.push(p);
            this.preview();
        }
        this.playerQ = '';
        this.playerResults = [];
    },
    submitForm(e) {
        if (this.reachCount > this.threshold && !this.confirmOpen) {
            e.preventDefault();
            this.confirmOpen = true;
        }
    }
}" x-init="preview()">
    <h2 class="mb-4 font-heading text-base font-extrabold text-content">{{ __('notifications::messages.send_card') }}</h2>

    <form method="POST" action="{{ route('notifications.store') }}" @submit="submitForm($event)" x-ref="sendForm" class="space-y-4">
        @csrf
        <input type="hidden" name="idempotency_token" value="{{ $idempotencyToken }}">
        <input type="hidden" name="audience_type" :value="audience">

        <div>
            <label class="mb-2 block text-xs font-semibold text-content-secondary">{{ __('notifications::messages.fields.who_receives') }}</label>
            <div class="flex flex-wrap gap-1.5">
                @foreach (['all', 'parents', 'players', 'coaches', 'team', 'players_list', 'late_payers'] as $aud)
                    <button type="button" @click="audience = '{{ $aud }}'; preview()" :class="audience === '{{ $aud }}' ? 'border-brand bg-brand text-on-brand' : 'border-line bg-surface-muted text-content-secondary hover:border-line-strong hover:text-content'" class="rounded-full border px-3 py-1.5 text-xs font-semibold transition">
                        {{ __('notifications::messages.audiences.'.$aud) }}
                    </button>
                @endforeach
            </div>
        </div>

        <div x-show="audience === 'team'" x-cloak>
            <select name="team_id" x-model="teamId" @change="preview()" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                <option value="">{{ __('notifications::messages.fields.team') }}</option>
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}">{{ $team->name }}</option>
                @endforeach
            </select>
        </div>

        <div x-show="audience === 'players_list'" x-cloak class="space-y-2">
            <div class="relative">
                <input type="text" x-model="playerQ" @input.debounce.250ms="searchPlayers()" placeholder="{{ __('notifications::messages.fields.players') }}" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                <div x-show="playerResults.length > 0" class="absolute z-10 mt-1 max-h-40 w-full overflow-auto rounded-control border border-line bg-surface shadow-lg">
                    <template x-for="p in playerResults" :key="p.id">
                        <button type="button" @click="addPlayer(p)" class="block w-full px-3 py-2 text-start text-xs text-content hover:bg-surface-muted" x-text="p.name"></button>
                    </template>
                </div>
            </div>
            <div class="flex flex-wrap gap-1.5">
                <template x-for="(p, idx) in selectedPlayers" :key="p.id">
                    <span class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-muted px-2.5 py-1 text-xs text-content">
                        <input type="hidden" name="player_ids[]" :value="p.id">
                        <span x-text="p.name"></span>
                        <button type="button" @click="selectedPlayers.splice(idx, 1); preview()" class="text-brand">×</button>
                    </span>
                </template>
            </div>
        </div>

        <p class="rounded-control border border-divider bg-surface-muted px-3 py-2 text-xs font-semibold text-content" x-show="reachLabel" x-text="reachLabel"></p>

        <x-ui::field :label="__('notifications::messages.fields.type')" required>
            <select name="type" class="h-10 w-full rounded-control border border-line bg-surface px-3 text-sm text-content focus:border-brand focus:outline-none">
                @foreach ($types as $t)
                    <option value="{{ $t->value }}">{{ $t->label() }}</option>
                @endforeach
            </select>
        </x-ui::field>

        <x-ui::target-picker :targets="$targets" :screens="$screens" :target-options="$targetOptions" :selected-type="old('target_type', 'app_screen')" :selected-value="old('target_value', 'notifications')" />

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <x-ui::field :label="__('notifications::messages.fields.title_ar')" :error="$errors->first('title_ar')" required><x-ui::input name="title_ar" :value="old('title_ar')" maxlength="100" required /></x-ui::field>
            <x-ui::field :label="__('notifications::messages.fields.title_en')" :error="$errors->first('title_en')"><x-ui::input name="title_en" :value="old('title_en')" maxlength="100" dir="ltr" /></x-ui::field>
        </div>
        <x-ui::field :label="__('notifications::messages.fields.body_ar')" :error="$errors->first('body_ar')" required><x-ui::textarea name="body_ar" rows="3" maxlength="500" required>{{ old('body_ar') }}</x-ui::textarea></x-ui::field>
        <x-ui::field :label="__('notifications::messages.fields.body_en')" :error="$errors->first('body_en')"><x-ui::textarea name="body_en" rows="2" maxlength="500" dir="ltr">{{ old('body_en') }}</x-ui::textarea></x-ui::field>

        <div class="space-y-2">
            <label class="block text-xs font-semibold text-content-secondary">{{ app()->getLocale() === 'ar' ? 'توقيت الإرسال' : 'Delivery timing' }}</label>
            <div class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="send_mode" :value="sendMode">
                <div class="inline-flex rounded-control border border-line bg-surface-muted p-1">
                    <button type="button" @click="sendMode = 'now'" :class="sendMode === 'now' ? 'bg-surface text-content shadow-sm border-line-strong' : 'text-content-muted hover:text-content border-transparent'" class="rounded-control border px-3 py-1 text-xs font-semibold transition">{{ __('notifications::messages.fields.send_now') }}</button>
                    <button type="button" @click="sendMode = 'scheduled'" :class="sendMode === 'scheduled' ? 'bg-surface text-content shadow-sm border-line-strong' : 'text-content-muted hover:text-content border-transparent'" class="rounded-control border px-3 py-1 text-xs font-semibold transition">{{ __('notifications::messages.fields.scheduled') }}</button>
                </div>
                <input x-show="sendMode === 'scheduled'" x-cloak type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" class="h-9 rounded-control border border-line bg-surface px-3 text-xs text-content focus:border-brand focus:outline-none">
            </div>
        </div>

        <div class="flex justify-end"><x-ui::button type="submit" variant="primary">{{ __('notifications::messages.actions.send') }}</x-ui::button></div>

        <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-card border border-line bg-surface p-6 shadow-xl">
                <p class="text-sm text-content" x-text="`{{ __('notifications::messages.actions.confirm_large', ['count' => '__C__']) }}`.replace('__C__', reachCount)"></p>
                <div class="mt-4 flex justify-end gap-2">
                    <x-ui::button type="button" variant="outline" size="sm" @click="confirmOpen = false">{{ __('banners::messages.actions.cancel') }}</x-ui::button>
                    <x-ui::button type="button" variant="primary" size="sm" @click="$refs.sendForm.submit()">{{ __('notifications::messages.actions.send') }}</x-ui::button>
                </div>
            </div>
        </div>
    </form>
</div>
</x-ui::card>
