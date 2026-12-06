import { customerMethods } from './customer-search';

export function registerPos(Alpine) {
  Alpine.data('posRegister', (cfg) => ({
    quoteUrl: cfg.quoteUrl,
    searchUrl: cfg.searchUrl,
    checkoutUrl: cfg.checkoutUrl,
    holdUrl: cfg.holdUrl,
    csrf: cfg.csrf,
    customerType: cfg.player ? 'player' : 'walk_in',
    player: cfg.player,
    customerName: cfg.customerName || '',
    heldInvoiceId: cfg.heldInvoiceId || null,
    searchQuery: '',
    searchResults: [],
    category: 'all',
    sizePickerItem: null,
    lines: cfg.lines || [],
    discountType: cfg.discountType || 'none',
    discountAmount: cfg.discountAmount || '',
    discountReason: cfg.discountReason || '',
    paymentMethod: 'cash',
    paymentAccountId: '',
    amountReceived: '',
    quote: { lines: [], subtotal: '0.00', discountAmount: '0.00', total: '0.00', changeGiven: null, siblingEligible: false, siblingPercent: 10, errors: [] },
    submitting: false,
    errorMessage: '',
    _quoteTimer: null,
    _searchTimer: null,

    init() {
      if (this.lines.length > 0) this.refreshQuote();
    },

    ...customerMethods(),

    addItem(item, size = null) {
      if (item.hasSizes && size === null) {
        this.sizePickerItem = item;
        return;
      }
      this.sizePickerItem = null;
      const existing = this.lines.find((l) => l.kind === item.kind && l.item_id === item.itemId && (l.size ?? null) === (size ?? null));
      if (existing) existing.quantity += 1;
      else this.lines.push({ kind: item.kind, item_id: item.itemId, size, quantity: 1 });
      this.refreshQuote();
    },

    addDueLine(due) {
      if (!due.cartLine) return;
      const cl = due.cartLine;
      if (this.lines.some((l) => l.kind === cl.kind && l.item_id === cl.itemId)) return;
      this.lines.push({ kind: cl.kind, item_id: cl.itemId, size: cl.size ?? null, quantity: cl.quantity || 1 });
      this.refreshQuote();
    },

    stepQty(idx, delta) {
      this.lines[idx].quantity += delta;
      if (this.lines[idx].quantity <= 0) this.lines.splice(idx, 1);
      this.refreshQuote();
    },

    removeLine(idx) {
      this.lines.splice(idx, 1);
      this.refreshQuote();
    },

    resetCart() {
      this.lines = [];
      this.discountType = 'none';
      this.discountAmount = '';
      this.discountReason = '';
      this.amountReceived = '';
      this.heldInvoiceId = null;
      this.errorMessage = '';
      this.refreshQuote();
    },

    refreshQuote() {
      clearTimeout(this._quoteTimer);
      this._quoteTimer = setTimeout(async () => {
        const res = await fetch(this.quoteUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, Accept: 'application/json' },
          body: JSON.stringify(this.payload()),
        });
        if (res.ok) this.quote = await res.json();
      }, 100);
    },

    payload() {
      return {
        player_id: this.player ? this.player.id : null,
        customer_name: this.player ? null : this.customerName,
        held_invoice_id: this.heldInvoiceId,
        lines: this.lines,
        discount_type: this.discountType,
        discount_amount: this.discountAmount || 0,
        discount_reason: this.discountReason,
        payment_method: this.paymentMethod,
        payment_account_id: this.paymentAccountId ? Number(this.paymentAccountId) : null,
        amount_received: this.amountReceived || null,
      };
    },

    async submitSale(url, isHold = false) {
      this.submitting = true;
      this.errorMessage = '';
      try {
        const res = await fetch(url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, Accept: 'application/json' },
          body: JSON.stringify(this.payload()),
        });
        const data = await res.json();
        if (!res.ok) { this.errorMessage = data.message || 'Error'; return; }
        if (isHold) window.location.href = data.redirect_url;
        else { window.open(data.receipt_url, '_blank'); this.resetCart(); }
      } finally {
        this.submitting = false;
      }
    },
  }));
}
