@props(['unavailable', 'isLocked'])

<div class="space-y-4">
  <x-ui::card
    data-drop-bench=""
    x-on:dragover.prevent="if (dragging?.source === 'slot') dragOverTarget = { source: 'bench', index: null }"
    x-on:dragleave="if (isDragOver('bench', null)) dragOverTarget = null"
    x-on:drop.prevent="dropOnBench(null)"
    ::class="isDragOver('bench', null) ? 'ring-2 ring-brand' : ''"
  >
    <div class="mb-3 flex items-center justify-between gap-2">
      <h3 class="font-heading text-[16px] font-extrabold text-content">{{ __('lineup::messages.bench_title') }}</h3>
      <span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-[12px] font-bold text-content-secondary" x-text="bench.length"></span>
    </div>

    {{-- Search Filter --}}
    <div class="mb-3">
      <div class="relative">
        <x-lucide-search class="pointer-events-none absolute top-1/2 start-3 size-3.5 -translate-y-1/2 text-content-muted" />
        <input
          type="search"
          x-model="benchSearch"
          placeholder="{{ __('lineup::messages.bench_search') }}"
          class="w-full rounded-control border border-line bg-surface-muted py-2 ps-8 pe-3 text-[12.5px] text-content placeholder:text-content-muted focus:border-brand focus:outline-none"
        >
      </div>
    </div>

    <template x-if="bench.length === 0">
      <p class="py-4 text-center text-[13px] text-content-muted">{{ __('lineup::messages.bench_empty') }}</p>
    </template>

    <div class="max-h-[420px] divide-y divide-divider overflow-y-auto pe-1">
      <template x-for="entry in filteredBench()" :key="entry.id">
        <div
          :data-drop-bench="entry.idx"
          :draggable="!isLocked"
          x-on:dragstart="startDrag($event, 'bench', entry.idx)"
          x-on:dragend="endDrag()"
          x-on:dragover.prevent.stop="dragOverTarget = { source: 'bench', index: entry.idx }"
          x-on:drop.prevent.stop="dropOnBench(entry.idx)"
          x-on:touchstart="onTouchStart($event, 'bench', entry.idx)"
          :class="[
            !isLocked ? 'cursor-grab active:cursor-grabbing hover:bg-surface-muted/60' : '',
            isDragOver('bench', entry.idx) ? 'bg-brand-soft/40' : '',
            isSelected('bench', entry.idx) ? 'bg-brand-soft/30 ring-1 ring-brand' : '',
          ]"
          class="flex items-center justify-between gap-2 rounded-control px-2 py-2.5 transition"
        >
          <div class="flex min-w-0 items-center gap-2.5">
            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-surface-muted text-[12px] font-bold text-content" x-text="entry.player?.jersey ?? '—'"></span>
            <div class="min-w-0">
              <p class="truncate text-[13.5px] font-semibold text-content" x-text="entry.player?.name"></p>
              <p class="truncate text-[11.5px] text-content-muted" x-text="entry.player?.position"></p>
            </div>
          </div>

          @if (! $isLocked)
            <button
              type="button"
              x-on:click="selectBench(entry.idx)"
              :class="isSelected('bench', entry.idx) ? 'bg-brand text-on-brand border-brand' : 'bg-surface text-content border-line hover:bg-surface-muted'"
              class="shrink-0 rounded-control border px-2.5 py-1 text-[12px] font-semibold transition cursor-pointer"
              x-text="isSelected('bench', entry.idx) ? '{{ __('lineup::messages.selected') }}' : '{{ __('lineup::messages.swap') }}'"
            ></button>
          @endif
        </div>
      </template>
    </div>
  </x-ui::card>

  @if ($unavailable->isNotEmpty())
    <x-ui::card>
      <h3 class="mb-3 font-heading text-[16px] font-extrabold text-content">{{ __('lineup::messages.unavailable_title') }}</h3>

      <div class="divide-y divide-divider">
        @foreach ($unavailable as $row)
          @php($player = $row['player'])
          <div class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0">
            <div class="min-w-0">
              <p class="truncate text-[13.5px] font-semibold text-content">{{ $player->name }}</p>
              <x-ui::badge variant="warning" class="mt-1">
                {{ __("lineup::messages.unavailable_reasons.{$row['reason']}") }}
              </x-ui::badge>
            </div>

            @if ($row['reason'] === 'injured')
              <form method="POST" action="{{ route('players.injury.update', $player) }}">
                @csrf
                <input type="hidden" name="injured_until" value="">
                <x-ui::button type="submit" variant="outline" size="sm">
                  {{ __('lineup::messages.clear_injury') }}
                </x-ui::button>
              </form>
            @endif
          </div>
        @endforeach
      </div>
    </x-ui::card>
  @endif
</div>
