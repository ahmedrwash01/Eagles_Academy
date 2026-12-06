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
    benchSearch: '',
    history: [],
    isDirty: false,
    touchDrag: null,

    currentLayout() {
      return this.layouts[this.formation] || [];
    },

    playerOf(playerId) {
      return playerId ? this.players[playerId] || null : null;
    },

    filteredBench() {
      const q = this.benchSearch.trim().toLowerCase();
      return this.bench
        .map((id, idx) => ({ id, idx, player: this.playerOf(id) }))
        .filter((entry) => {
          if (!q) return true;
          const name = (entry.player?.name || '').toLowerCase();
          const pos = (entry.player?.position || '').toLowerCase();
          const jersey = String(entry.player?.jersey ?? '');
          return name.includes(q) || pos.includes(q) || jersey.includes(q);
        });
    },

    pushHistory() {
      this.history.push({
        formation: this.formation,
        slots: [...this.slots],
        bench: [...this.bench],
      });
      if (this.history.length > 25) {
        this.history.shift();
      }
      this.isDirty = true;
    },

    undo() {
      if (this.isLocked || this.history.length === 0) return;
      const prev = this.history.pop();
      this.formation = prev.formation;
      this.slots = prev.slots;
      this.bench = prev.bench;
      this.selected = null;
      this.isDirty = this.history.length > 0;
    },

    setFormation(next) {
      if (this.isLocked || !this.layouts[next] || this.formation === next) return;
      this.pushHistory();
      this.formation = next;
    },

    isSelected(source, index) {
      return this.selected !== null && this.selected.source === source && this.selected.index === index;
    },

    isDragOver(source, index = null) {
      return this.dragOverTarget !== null && this.dragOverTarget.source === source && this.dragOverTarget.index === index;
    },

    clearSelection() {
      this.selected = null;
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
      } else if (source === 'bench' && benchIndex !== null && index !== benchIndex) {
        this.swap('bench', index, 'bench', benchIndex);
      }
    },

    // Touch drag support for mobile / tablets
    onTouchStart(event, source, index) {
      if (this.isLocked) return;
      if (source === 'slot' && this.slots[index] === null) return;
      const touch = event.touches?.[0];
      if (!touch) return;
      const playerId = source === 'slot' ? this.slots[index] : this.bench[index];
      this.touchDrag = {
        source,
        index,
        player: this.playerOf(playerId),
        x: touch.clientX,
        y: touch.clientY,
        moved: false,
      };
    },

    onTouchMove(event) {
      if (!this.touchDrag) return;
      const touch = event.touches?.[0];
      if (!touch) return;
      const dx = Math.abs(touch.clientX - this.touchDrag.x);
      const dy = Math.abs(touch.clientY - this.touchDrag.y);
      if (dx > 8 || dy > 8) {
        this.touchDrag.moved = true;
        event.preventDefault();
      }
      this.touchDrag.x = touch.clientX;
      this.touchDrag.y = touch.clientY;

      const el = document.elementFromPoint(touch.clientX, touch.clientY);
      const slotEl = el?.closest?.('[data-drop-slot]');
      const benchEl = el?.closest?.('[data-drop-bench]');
      if (slotEl) {
        this.dragOverTarget = { source: 'slot', index: Number(slotEl.dataset.dropSlot) };
      } else if (benchEl) {
        const bIdx = benchEl.dataset.dropBench === '' ? null : Number(benchEl.dataset.dropBench);
        this.dragOverTarget = { source: 'bench', index: bIdx };
      } else {
        this.dragOverTarget = null;
      }
    },

    onTouchEnd() {
      if (!this.touchDrag) return;
      const drag = this.touchDrag;
      const target = this.dragOverTarget;
      this.touchDrag = null;
      this.dragOverTarget = null;

      if (!drag.moved || !target) return;
      if (target.source === 'slot') {
        if (drag.source === 'slot' && drag.index === target.index) return;
        this.swap(drag.source, drag.index, 'slot', target.index);
      } else if (target.source === 'bench') {
        if (drag.source === 'slot') {
          if (target.index !== null) this.swap('slot', drag.index, 'bench', target.index);
          else this.moveSlotToBench(drag.index);
        } else if (drag.source === 'bench' && target.index !== null && drag.index !== target.index) {
          this.swap('bench', drag.index, 'bench', target.index);
        }
      }
    },

    moveSlotToBench(slotIndex) {
      if (this.isLocked) return;
      const playerId = this.slots[slotIndex];
      if (!playerId) return;
      this.pushHistory();
      const nextSlots = [...this.slots];
      nextSlots[slotIndex] = null;
      this.slots = nextSlots;
      if (!this.bench.includes(playerId)) {
        this.bench = [...this.bench, playerId];
      }
      if (this.isSelected('slot', slotIndex)) {
        this.selected = null;
      }
    },

    clearPitch() {
      if (this.isLocked || this.startersCount() === 0) return;
      this.pushHistory();
      const returning = this.slots.filter((id) => id !== null && id !== undefined);
      this.slots = Array(11).fill(null);
      this.bench = [...this.bench, ...returning.filter((id) => !this.bench.includes(id))];
      this.selected = null;
    },

    autoFill() {
      if (this.isLocked || this.bench.length === 0) return;
      const emptyIndices = this.slots
        .map((id, i) => (id === null || id === undefined ? i : -1))
        .filter((i) => i !== -1);

      if (emptyIndices.length === 0) return;

      this.pushHistory();
      const nextSlots = [...this.slots];
      const pool = [...this.bench];
      const layout = this.currentLayout();

      const roleKeywords = {
        GK: ['gk', 'goalkeeper', 'حارس'],
        DEF: ['def', 'cb', 'lb', 'rb', 'مدافع', 'دفاع', 'ظهير'],
        MID: ['mid', 'cm', 'cdm', 'cam', 'وسط'],
        FWD: ['fwd', 'st', 'lw', 'rw', 'cf', 'مهاجم', 'هجوم', 'جناح'],
      };

      // First pass: match players by role
      for (const slotIdx of emptyIndices) {
        const role = layout[slotIdx]?.role || '';
        const keywords = roleKeywords[role] || [];
        const matchIdx = pool.findIndex((pid) => {
          const pos = (this.playerOf(pid)?.position || '').toLowerCase();
          return keywords.some((kw) => pos.includes(kw));
        });
        if (matchIdx !== -1) {
          nextSlots[slotIdx] = pool.splice(matchIdx, 1)[0];
        }
      }

      // Second pass: fill remaining empty slots in order
      for (const slotIdx of emptyIndices) {
        if (nextSlots[slotIdx] === null && pool.length > 0) {
          nextSlots[slotIdx] = pool.shift();
        }
      }

      this.slots = nextSlots;
      this.bench = pool;
      this.selected = null;
    },

    swap(srcA, idxA, srcB, idxB) {
      this.pushHistory();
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
