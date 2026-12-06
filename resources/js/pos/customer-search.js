export function customerMethods() {
  return {
    debouncedSearch() {
      clearTimeout(this._searchTimer);
      if (this.searchQuery.trim().length < 1) {
        this.searchResults = [];
        return;
      }
      this._searchTimer = setTimeout(async () => {
        const res = await fetch(`${this.searchUrl}?q=${encodeURIComponent(this.searchQuery)}`);
        const data = await res.json();
        this.searchResults = data.players || [];
      }, 220);
    },

    selectPlayer(p) {
      this.customerType = 'player';
      this.player = p;
      this.searchResults = [];
      this.searchQuery = '';
      this.refreshQuote();
    },

    switchWalkIn() {
      this.customerType = 'walk_in';
      this.player = null;
      this.discountType = 'none';
      this.refreshQuote();
    },
  };
}
