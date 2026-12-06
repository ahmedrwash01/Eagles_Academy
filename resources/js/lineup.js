export function registerLineupEditor(Alpine) {
  Alpine.data('lineupEditor', (initialState, layouts, isLocked) => ({
    formation: initialState.formation || '4-3-3',
    slots: Array.isArray(initialState.slots) ? [...initialState.slots] : Array(11).fill(null),
    bench: Array.isArray(initialState.bench) ? [...initialState.bench] : [],
    players: initialState.players || {},
    layouts: layouts || {},
    isLocked: Boolean(isLocked),
    selected: null,
    dragging: null,
    dragOverTarget: null,

    currentLayout() {
      return this.layouts[this.formation] || [];
    },

    playerOf(playerId) {
      return playerId ? this.players[playerId] || null : null;
    },

    setFormation(next) {
      if (this.isLocked || !this.layouts[next]) return;
      this.formation = next;
    },

    isSelected(source, index) {
      return this.selected !== null && this.selected.source === source && this.selected.index === index;
    },

    isDragOver(source, index = null) {
      return this.dragOverTarget !== null && this.dragOverTarget.source === source && this.dragOverTarget.index === index;
    },

    selectSlot(slotIndex) {
      if (this.isLocked) return;
      this.handleSelect('slot', slotIndex);
    },

    selectBench(benchIndex) {
      if (this.isLocked) return;
      this.handleSelect('bench', benchIndex);
    },

    handleSelect(source, index) {
      if (this.selected === null) {
        if (source === 'slot' && this.slots[index] === null) return;
        this.selected = { source, index };
        return;
      }

      if (this.selected.source === source && this.selected.index === index) {
        this.selected = null;
        return;
      }

      const first = this.selected;
      this.swap(first.source, first.index, source, index);
      this.selected = null;
    },

    startDrag(event, source, index) {
      if (this.isLocked) {
        event.preventDefault();
        return;
      }
      if (source === 'slot' && this.slots[index] === null) {
        event.preventDefault();
        return;
      }
      this.dragging = { source, index };
      this.selected = null;
      if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', `${source}:${index}`);
      }
    },

    endDrag() {
      this.dragging = null;
      this.dragOverTarget = null;
    },

    dropOnSlot(slotIndex) {
      if (this.isLocked || this.dragging === null) return;
      const { source, index } = this.dragging;
      this.endDrag();
      if (source === 'slot' && index === slotIndex) return;
      this.swap(source, index, 'slot', slotIndex);
    },

    dropOnBench(benchIndex = null) {
      if (this.isLocked || this.dragging === null) return;
      const { source, index } = this.dragging;
      this.endDrag();
      if (source === 'slot') {
        if (benchIndex !== null) {
          this.swap('slot', index, 'bench', benchIndex);
        } else {
          this.moveSlotToBench(index);
        }
      }
    },

    moveSlotToBench(slotIndex) {
      const playerId = this.slots[slotIndex];
      if (!playerId) return;
      const nextSlots = [...this.slots];
      nextSlots[slotIndex] = null;
      this.slots = nextSlots;
      if (!this.bench.includes(playerId)) {
        this.bench = [...this.bench, playerId];
      }
    },

    swap(srcA, idxA, srcB, idxB) {
      const nextSlots = [...this.slots];
      const nextBench = [...this.bench];

      const valA = srcA === 'slot' ? nextSlots[idxA] : nextBench[idxA];
      const valB = srcB === 'slot' ? nextSlots[idxB] : nextBench[idxB];

      if (srcA === 'slot') nextSlots[idxA] = valB ?? null;
      else nextBench[idxA] = valB ?? null;

      if (srcB === 'slot') nextSlots[idxB] = valA ?? null;
      else nextBench[idxB] = valA ?? null;

      this.slots = nextSlots;
      this.bench = nextBench.filter((id) => id !== null && id !== undefined);
    },

    startersCount() {
      return this.slots.filter((id) => id !== null && id !== undefined).length;
    },
  }));
}
