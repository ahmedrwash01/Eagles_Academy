<div class="rounded-2xl border border-line bg-surface p-5 space-y-4">
  <div class="flex items-center justify-between border-b border-divider pb-3">
    <span class="text-sm font-semibold text-content">{{ __('pos::messages.cart.invoice_preview', ['number' => $nextNumber]) }}</span>
    <button type="button" x-show="lines.length > 0" @click="resetCart()" class="text-xs text-rose-600 hover:underline">{{ __('pos::messages.cart.cancel') }}</button>
  </div>

  <div x-show="lines.length === 0" class="py-8 text-center text-xs text-content-hint">{{ __('pos::messages.cart.empty') }}</div>

  <div x-show="lines.length > 0" class="space-y-2">
    <template x-for="(line, idx) in quote.lines" :key="idx">
      <div class="flex items-center justify-between gap-2 rounded-xl border border-divider p-2.5 text-xs">
        <div class="min-w-0 flex-1">
          <div class="font-semibold text-content" x-text="document.documentElement.lang === 'ar' ? line.titleAr : line.titleEn"></div>
          <div x-show="line.periodText" class="text-[11px] text-content-muted" x-text="line.periodText"></div>
          <div x-show="line.size" class="text-[11px] text-content-muted" x-text="'Size ' + line.size"></div>
        </div>
        <div class="flex items-center gap-1.5">
          <button type="button" @click="stepQty(idx, -1)" class="size-6 rounded border border-line">-</button>
          <span class="w-5 text-center tabular-nums" x-text="line.quantity"></span>
          <button type="button" @click="stepQty(idx, 1)" class="size-6 rounded border border-line">+</button>
        </div>
        <div class="w-16 text-end font-semibold tabular-nums" x-text="line.netTotal"></div>
        <button type="button" @click="removeLine(idx)" class="text-content-hint hover:text-rose-600">×</button>
      </div>
    </template>
  </div>

  <div class="space-y-2 border-t border-divider pt-3 text-xs">
    <div class="font-semibold text-content-secondary">{{ __('pos::messages.cart.discount') }}</div>
    <div class="flex flex-wrap gap-3">
      <label class="inline-flex items-center gap-1.5"><input type="radio" value="none" x-model="discountType" @change="refreshQuote()"> {{ __('pos::messages.cart.discount_none') }}</label>
      <label x-show="quote.siblingEligible" class="inline-flex items-center gap-1.5"><input type="radio" value="sibling" x-model="discountType" @change="refreshQuote()"> <span x-text="'{{ __('pos::messages.cart.discount_sibling', ['percent' => '']) }}'.replace('%', quote.siblingPercent + '%')"></span></label>
      <label class="inline-flex items-center gap-1.5"><input type="radio" value="manual" x-model="discountType" @change="refreshQuote()"> {{ __('pos::messages.cart.discount_manual') }}</label>
    </div>
    <div x-show="discountType === 'manual'" class="grid grid-cols-2 gap-2">
      <input type="number" step="0.01" min="0" x-model="discountAmount" @input="refreshQuote()" placeholder="0.00" class="rounded-lg border border-line px-2.5 py-1.5 text-xs">
      <input type="text" x-model="discountReason" @input="refreshQuote()" placeholder="{{ __('pos::messages.cart.discount_reason') }}" class="rounded-lg border border-line px-2.5 py-1.5 text-xs">
    </div>
  </div>

  <div class="space-y-1.5 border-t border-divider pt-3 text-xs">
    <div class="flex justify-between text-content-muted"><span>{{ __('pos::messages.cart.subtotal') }}</span><span class="tabular-nums" x-text="quote.subtotal + ' {{ __('pos::messages.currency') }}'"></span></div>
    <div class="flex justify-between text-content-muted"><span>{{ __('pos::messages.cart.discount') }}</span><span class="tabular-nums" x-text="'-' + quote.discountAmount"></span></div>
    <div class="flex justify-between text-base font-bold text-content"><span>{{ __('pos::messages.cart.total') }}</span><span class="tabular-nums" x-text="quote.total + ' {{ __('pos::messages.currency') }}'"></span></div>
  </div>

  <div class="space-y-2 border-t border-divider pt-3 text-xs">
    <div class="font-semibold text-content-secondary">{{ __('pos::messages.cart.method') }}</div>
    <div class="grid grid-cols-5 gap-1.5">
      @foreach (['cash', 'card', 'wallet', 'instapay', 'bank_transfer'] as $m)
        <button type="button" @click="paymentMethod = '{{ $m }}'; paymentAccountId = ''; refreshQuote()" :class="paymentMethod === '{{ $m }}' ? 'bg-strong text-on-strong' : 'bg-surface-muted text-content-secondary'" class="rounded-lg py-2 text-[11px] font-medium">{{ __("billing::messages.methods.{$m}") }}</button>
      @endforeach
    </div>
    <div x-show="['wallet', 'instapay', 'bank_transfer'].includes(paymentMethod)" x-cloak class="pt-1">
      <select x-model="paymentAccountId" class="w-full rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-content">
        <option value="">—</option>
        @foreach ($paymentAccounts ?? [] as $acc)
          <option value="{{ $acc->id }}" x-show="paymentMethod === '{{ $acc->type->value }}'">{{ $acc->provider_label }} — {{ $acc->account_identifier }}</option>
        @endforeach
      </select>
    </div>
    <div x-show="paymentMethod === 'cash'" class="grid grid-cols-2 gap-2 pt-1">
      <input type="number" step="0.01" min="0" x-model="amountReceived" @input="refreshQuote()" placeholder="{{ __('pos::messages.cart.received') }}" class="rounded-lg border border-line px-2.5 py-1.5 text-xs tabular-nums">
      <div class="flex items-center justify-end text-xs font-semibold text-emerald-700" x-text="quote.changeGiven !== null ? '{{ __('pos::messages.cart.change') }}: ' + quote.changeGiven : ''"></div>
    </div>
  </div>

  <div x-show="errorMessage || (quote.errors && quote.errors.length > 0)" class="rounded-xl bg-rose-50 p-3 text-xs text-rose-700">
    <div x-text="errorMessage || quote.errors[0]"></div>
  </div>

  <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
    <button type="button" :disabled="submitting || lines.length === 0" @click="submitSale(checkoutUrl, false)" class="rounded-xl bg-strong px-4 py-2.5 text-xs font-semibold text-on-strong hover:bg-strong disabled:opacity-50">{{ __('pos::messages.cart.complete') }}</button>
    <button type="button" :disabled="submitting || lines.length === 0" @click="submitSale(holdUrl, true)" class="rounded-xl border border-line px-4 py-2.5 text-xs font-semibold text-content-secondary hover:bg-surface-muted disabled:opacity-50">{{ __('pos::messages.cart.hold') }}</button>
  </div>

  <p class="text-[11px] text-content-hint">{{ __('pos::messages.cart.footnote') }}</p>
</div>
