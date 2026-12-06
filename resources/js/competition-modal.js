export function registerCompetitionModal(Alpine) {
  Alpine.data('competitionModal', (storeUrl) => ({
    open: false,
    nameAr: '',
    nameEn: '',
    error: '',
    saving: false,

    async submit() {
      this.error = '';
      this.saving = true;

      try {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const response = await fetch(storeUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': token,
          },
          body: JSON.stringify({ name_ar: this.nameAr, name_en: this.nameEn }),
        });

        const payload = await response.json();
        if (!response.ok) {
          this.error = payload.message || 'Error';
          return;
        }

        window.dispatchEvent(new CustomEvent('competition-created', { detail: payload }));
        this.nameAr = '';
        this.nameEn = '';
        this.open = false;
      } catch {
        this.error = 'Network error';
      } finally {
        this.saving = false;
      }
    },
  }));
}
