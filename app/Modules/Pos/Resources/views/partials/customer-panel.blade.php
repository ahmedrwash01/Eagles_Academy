<div class="rounded-2xl border border-line bg-surface p-5 space-y-4">
  <div class="flex flex-wrap gap-2">
    <button type="button" @click="customerType = 'player'" :class="customerType === 'player' ? 'bg-strong text-on-strong' : 'bg-surface-muted text-content-secondary'" class="rounded-full px-3 py-1.5 text-xs font-medium">
      {{ __('pos::messages.customer.registered') }}
    </button>
    <button type="button" @click="switchWalkIn()" :class="customerType === 'walk_in' ? 'bg-strong text-on-strong' : 'bg-surface-muted text-content-secondary'" class="rounded-full px-3 py-1.5 text-xs font-medium">
      {{ __('pos::messages.customer.walk_in') }}
    </button>
  </div>

  <div x-show="customerType === 'player'" class="relative space-y-3">
    <input
      type="text"
      x-model="searchQuery"
      @input="debouncedSearch()"
      placeholder="{{ __('pos::messages.customer.search_placeholder') }}"
      class="w-full rounded-xl border border-line px-3.5 py-2 text-sm"
    >

    <div x-show="searchResults.length > 0" class="absolute z-20 w-full rounded-xl border border-line bg-surface shadow-lg divide-y divide-divider max-h-56 overflow-y-auto">
      <template x-for="p in searchResults" :key="p.id">
        <button type="button" @click="selectPlayer(p)" class="flex w-full items-center justify-between px-4 py-2.5 text-start text-xs hover:bg-surface-muted">
          <div>
            <div class="font-semibold text-content" x-text="p.name"></div>
            <div class="text-content-muted" x-text="(p.guardian_name || '') + ' · ' + (p.guardian_phone || '')"></div>
          </div>
          <span class="text-content-hint" x-text="p.jersey_number ? '#' + p.jersey_number : ''"></span>
        </button>
      </template>
    </div>

    <div x-show="player" class="rounded-xl bg-strong p-4 text-on-strong space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <div class="text-sm font-bold" x-text="player?.name"></div>
          <div class="text-xs text-on-ink-soft" x-text="(player?.guardian_name || '') + ' · ' + (player?.guardian_phone || '')"></div>
        </div>
        <span x-show="player?.sibling_available" class="rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-[11px] font-medium text-emerald-300">
          {{ __('pos::messages.customer.sibling_available') }}
        </span>
      </div>

      <div x-show="player && player.dues && player.dues.length > 0" class="space-y-2 border-t border-slate-700 pt-3">
        <div class="text-[11px] font-semibold text-on-strong/75">{{ __('pos::messages.customer.dues_title') }}</div>
        <template x-for="(due, idx) in (player?.dues || [])" :key="idx">
          <div class="flex items-center justify-between gap-2 rounded-lg bg-strong px-3 py-2 text-xs">
            <div>
              <div class="font-medium text-white" x-text="due.title"></div>
              <div class="text-[11px] text-content-hint" x-text="due.subtitle"></div>
            </div>
            <div class="flex items-center gap-2">
              <span class="tabular-nums font-semibold" x-text="due.amount + ' {{ __('pos::messages.currency') }}'"></span>
              <button type="button" x-show="due.cartLine" @click="addDueLine(due)" class="rounded-lg bg-surface px-2.5 py-1 text-[11px] font-semibold text-content">
                {{ __('pos::messages.customer.add_to_invoice') }}
              </button>
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>

  <div x-show="customerType === 'walk_in'">
    <input type="text" x-model="customerName" placeholder="{{ __('pos::messages.customer.walk_in_name') }}" class="w-full rounded-xl border border-line px-3.5 py-2 text-sm">
  </div>
</div>
