let nextToastId = 1;

export function registerToastStore(Alpine) {
  Alpine.store('toast', {
    items: [],

    push({ type = 'success', message = '', duration = 4500 }) {
      if (!message) {
        return;
      }

      const id = nextToastId++;
      this.items.push({ id, type, message });

      if (duration > 0) {
        setTimeout(() => this.dismiss(id), duration);
      }
    },

    dismiss(id) {
      this.items = this.items.filter((item) => item.id !== id);
    },
  });
}
