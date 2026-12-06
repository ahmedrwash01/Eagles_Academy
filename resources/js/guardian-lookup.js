export function registerGuardianLookup(Alpine) {
  Alpine.data('guardianLookup', ({ endpoint, initialPhone = '', initialName = '', initialAddress = '' }) => ({
    phone: initialPhone,
    name: initialName,
    address: initialAddress,
    linkedPlayers: [],
    found: false,

    async lookup() {
      const cleaned = (this.phone || '').trim();
      if (cleaned.length < 10) {
        this.found = false;
        this.linkedPlayers = [];
        return;
      }

      try {
        const res = await fetch(`${endpoint}?phone=${encodeURIComponent(cleaned)}`, {
          headers: { Accept: 'application/json' },
        });
        if (!res.ok) return;

        const payload = await res.json();
        if (payload.found && payload.guardian) {
          this.found = true;
          this.name = payload.guardian.name || this.name;
          this.address = payload.guardian.address || '';
          this.linkedPlayers = payload.guardian.players || [];
        } else {
          this.found = false;
          this.linkedPlayers = [];
        }
      } catch {
        this.found = false;
      }
    },
  }));
}
