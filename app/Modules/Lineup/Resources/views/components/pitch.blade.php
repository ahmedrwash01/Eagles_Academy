<div
  class="space-y-3"
  x-on:keydown.escape.window="clearSelection()"
  x-on:touchmove.window="onTouchMove($event)"
  x-on:touchend.window="onTouchEnd()"
>
  {{-- Tactical Toolbar --}}
  <div class="flex flex-wrap items-center justify-between gap-2 text-[12px] font-semibold text-content-muted">
    <div class="flex flex-wrap items-center gap-2">
      <span class="inline-flex items-center gap-1.5 rounded-full bg-surface-muted px-2.5 py-1 font-bold text-content">
        <span x-text="startersCount()"></span> / 11
      </span>

      <span
        x-show="isDirty"
        x-cloak
        class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2.5 py-1 text-[11px] font-bold text-amber-500"
      >
        {{ __('lineup::messages.unsaved') }}
      </span>

      <span class="hidden sm:inline text-[11.5px] text-content-muted">
        {{ __('lineup::messages.drag_hint') }}
      </span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <template x-if="!isLocked">
        <div class="flex items-center gap-1.5">
          <button
            type="button"
            x-on:click="undo()"
            :disabled="history.length === 0"
            class="inline-flex items-center gap-1 rounded-control border border-line bg-surface px-2.5 py-1 text-[11.5px] font-semibold text-content transition hover:bg-surface-muted disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
          >
            <x-lucide-undo-2 class="size-3.5" />
            <span>{{ __('lineup::messages.undo') }}</span>
          </button>

          <button
            type="button"
            x-on:click="autoFill()"
            :disabled="startersCount() >= 11 || bench.length === 0"
            class="inline-flex items-center gap-1 rounded-control border border-line bg-surface px-2.5 py-1 text-[11.5px] font-semibold text-content transition hover:bg-surface-muted disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
          >
            <x-lucide-sparkles class="size-3.5 text-brand" />
            <span>{{ __('lineup::messages.auto_fill') }}</span>
          </button>

          <button
            type="button"
            x-on:click="clearPitch()"
            :disabled="startersCount() === 0"
            class="inline-flex items-center gap-1 rounded-control border border-line bg-surface px-2.5 py-1 text-[11.5px] font-semibold text-content-muted transition hover:border-brand/50 hover:text-brand disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
          >
            <x-lucide-eraser class="size-3.5" />
            <span>{{ __('lineup::messages.clear_pitch') }}</span>
          </button>
        </div>
      </template>

      <div class="flex items-center gap-1 ps-1">
        <span>{{ __('lineup::messages.attack_direction') }}</span>
        <x-lucide-arrow-right class="size-4 rtl-flip text-brand" />
      </div>
    </div>
  </div>

  {{-- Pitch Surface --}}
  <div
    class="relative w-full overflow-hidden rounded-card border border-line shadow-lg select-none"
    style="aspect-ratio: 16 / 10; background: repeating-linear-gradient(90deg, var(--pitch) 0 10%, var(--pitch-alt) 10% 20%);"
  >
    {{-- Pitch Markings --}}
    <div class="pointer-events-none absolute inset-3 rounded-control border-2" style="border-color: var(--pitch-line);">
      {{-- Halfway Line --}}
      <div class="absolute inset-y-0 start-1/2 w-0.5 -translate-x-1/2" style="background: var(--pitch-line);"></div>
      {{-- Center Circle & Spot --}}
      <div class="absolute start-1/2 top-1/2 size-24 -translate-x-1/2 -translate-y-1/2 rounded-full border-2" style="border-color: var(--pitch-line);"></div>
      <div class="absolute start-1/2 top-1/2 size-2 -translate-x-1/2 -translate-y-1/2 rounded-full" style="background: var(--pitch-line);"></div>
      {{-- Penalty Areas --}}
      <div class="absolute start-0 top-1/2 h-[54%] w-[15%] -translate-y-1/2 border-2 border-s-0" style="border-color: var(--pitch-line);"></div>
      <div class="absolute start-0 top-1/2 h-[26%] w-[6%] -translate-y-1/2 border-2 border-s-0" style="border-color: var(--pitch-line);"></div>
      <div class="absolute end-0 top-1/2 h-[54%] w-[15%] -translate-y-1/2 border-2 border-e-0" style="border-color: var(--pitch-line);"></div>
      <div class="absolute end-0 top-1/2 h-[26%] w-[6%] -translate-y-1/2 border-2 border-e-0" style="border-color: var(--pitch-line);"></div>
    </div>

    {{-- Starter Nodes --}}
    <template x-for="slot in currentLayout()" :key="slot.index">
      <div
        :data-drop-slot="slot.index"
        :style="`inset-inline-start: ${slot.x}%; top: ${slot.y}%;`"
        class="group absolute flex flex-col items-center gap-1 ltr:-translate-x-1/2 rtl:translate-x-1/2 -translate-y-1/2"
      >
        <div class="relative">
          <button
            type="button"
            :draggable="!isLocked && slots[slot.index] !== null"
            x-on:click="selectSlot(slot.index)"
            x-on:dblclick="moveSlotToBench(slot.index)"
            x-on:dragstart="startDrag($event, 'slot', slot.index)"
            x-on:dragend="endDrag()"
            x-on:dragover.prevent="dragOverTarget = { source: 'slot', index: slot.index }"
            x-on:dragleave="if (isDragOver('slot', slot.index)) dragOverTarget = null"
            x-on:drop.prevent="dropOnSlot(slot.index)"
            x-on:touchstart="onTouchStart($event, 'slot', slot.index)"
            :class="[
              !isLocked && slots[slot.index] !== null ? 'cursor-grab active:cursor-grabbing' : 'cursor-pointer',
              slots[slot.index] === null
                ? 'border-2 border-dashed border-white/80 bg-black/35 text-white/90 hover:bg-black/50'
                : (slot.index === 0 ? 'bg-ink text-on-ink ring-2 ring-white/90' : 'bg-brand text-on-brand ring-2 ring-white/90'),
              (isSelected('slot', slot.index) || isDragOver('slot', slot.index)) ? 'scale-115 ring-4' : 'hover:scale-105',
              (selected !== null && !isSelected('slot', slot.index) && slots[slot.index] === null) ? 'animate-pulse border-amber-300' : '',
            ]"
            :style="(isSelected('slot', slot.index) || isDragOver('slot', slot.index)) ? 'box-shadow: 0 0 0 4px var(--swap-highlight);' : 'box-shadow: 0 4px 10px var(--marker-shadow);'"
            class="flex size-10 sm:size-11 items-center justify-center rounded-full font-heading text-[13px] font-extrabold transition duration-150 focus:outline-none"
            x-text="playerOf(slots[slot.index])?.jersey ?? (slot.index + 1)"
          ></button>

          {{-- Quick Send to Bench Button --}}
          <template x-if="!isLocked && slots[slot.index] !== null">
            <button
              type="button"
              x-on:click.stop="moveSlotToBench(slot.index)"
              title="{{ __('lineup::messages.bench_title') }}"
              class="absolute -top-1 -end-1 hidden group-hover:flex size-5 items-center justify-center rounded-full bg-ink text-white ring-1 ring-white/70 text-[11px] font-bold shadow hover:bg-brand cursor-pointer"
            >
              ×
            </button>
          </template>
        </div>

        <span
          class="max-w-28 truncate rounded-full px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-xs"
          :class="slots[slot.index] === null ? 'opacity-80' : ''"
          style="background: var(--marker-label); box-shadow: 0 2px 6px var(--marker-shadow);"
          x-text="playerOf(slots[slot.index])?.name ?? slot.role"
        ></span>
      </div>
    </template>

    {{-- Floating Touch Drag Ghost --}}
    <template x-if="touchDrag && touchDrag.moved && touchDrag.player">
      <div
        class="pointer-events-none fixed z-50 -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand px-3.5 py-1.5 text-xs font-bold text-white shadow-2xl ring-2 ring-white"
        :style="`left: ${touchDrag.x}px; top: ${touchDrag.y}px;`"
        x-text="touchDrag.player.name"
      ></div>
    </template>
  </div>
</div>
