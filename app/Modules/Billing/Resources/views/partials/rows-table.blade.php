@use('App\Modules\Billing\Enums\BillingRowState')

<div class="rounded-2xl border border-line bg-surface">
  <div class="flex flex-wrap items-center justify-between gap-3 border-b border-divider px-5 py-4">
    <h2 class="text-base font-semibold text-content">{{ __('billing::messages.tabs.title') }}</h2>

    <div class="flex flex-wrap gap-2">
      @foreach (['all', 'needs_action', 'late', 'frozen'] as $key)
        @php
          $active = $tab === $key;
          $href = $key === 'all' ? route('subscriptions.index') : route('subscriptions.index', ['tab' => $key]);
        @endphp
        <a
          href="{{ $href }}"
          class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition {{ $active ? 'bg-strong text-on-strong' : 'bg-surface-muted text-content-secondary hover:bg-surface-muted' }}"
        >
          <span>{{ __("billing::messages.tabs.{$key}") }}</span>
          <span class="{{ $active ? 'text-on-strong/75' : 'text-content-muted' }}">{{ $counts[$key] ?? 0 }}</span>
        </a>
      @endforeach
    </div>
  </div>

  @if ($rows->isEmpty())
    <div class="p-8 text-center text-sm text-content-muted">{{ __('billing::messages.table.empty') }}</div>
  @else
    <div class="overflow-x-auto">
      <table class="w-full text-start text-sm">
        <thead class="border-b border-divider bg-surface-muted text-xs text-content-muted">
          <tr>
            <th class="px-5 py-3 font-medium text-start">{{ __('billing::messages.table.player') }}</th>
            <th class="px-5 py-3 font-medium text-start">{{ __('billing::messages.table.item') }}</th>
            <th class="px-5 py-3 font-medium text-start">{{ __('billing::messages.table.amount') }}</th>
            <th class="px-5 py-3 font-medium text-start">{{ __('billing::messages.table.method') }}</th>
            <th class="px-5 py-3 font-medium text-start">{{ __('billing::messages.table.date') }}</th>
            <th class="px-5 py-3 font-medium text-end">{{ __('billing::messages.table.status_action') }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-divider">
          @foreach ($rows as $row)
            <tr>
              <td class="px-5 py-3.5 font-medium text-content">
                <a href="{{ route('players.show', $row->playerId) }}" class="hover:underline">{{ $row->playerName }}</a>
              </td>
              <td class="px-5 py-3.5 text-content-secondary">
                <div>{{ $row->itemLabel }}</div>
                @if ($row->paymentAccountLabel)
                  <div class="text-xs text-content-hint">{{ $row->paymentAccountLabel }}</div>
                @endif
              </td>
              <td class="px-5 py-3.5 tabular-nums text-content">
                <div>{{ number_format((float) $row->amount, 0) }} {{ __('billing::messages.stats.currency') }}</div>
                @if ((float) $row->discountAmount > 0)
                  <div class="text-[11px] text-emerald-600">{{ __('billing::messages.table.discount_hint', ['amount' => number_format((float) $row->discountAmount, 0)]) }}</div>
                @endif
              </td>
              <td class="px-5 py-3.5 text-xs text-content-muted">{{ $row->method ? __($row->method->labelKey()) : '—' }}</td>
              <td class="px-5 py-3.5 text-xs text-content-muted">{{ $row->date->format('Y-m-d') }}</td>
              <td class="px-5 py-3.5 text-end">
                @if ($row->state === BillingRowState::UnderReview && $row->paymentId !== null)
                  <a href="{{ route('subscriptions.index', ['tab' => $tab, 'review' => $row->paymentId]) }}" class="rounded-lg bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-pressed">
                    {{ __('billing::messages.table.review_payment') }}
                  </a>
                @elseif (in_array($row->state, [BillingRowState::AwaitingProof, BillingRowState::ProofRejected], true) && $row->paymentId !== null)
                  <div class="inline-flex items-center gap-1.5">
                    <a href="{{ route('subscriptions.index', ['tab' => $tab, 'review' => $row->paymentId]) }}" class="rounded-lg border border-line px-2.5 py-1 text-xs font-medium text-content-secondary hover:bg-surface-muted">
                      {{ __('billing::messages.table.attach_proof') }}
                    </a>
                    <form method="POST" action="{{ route('payments.cancel', $row->paymentId) }}" class="inline">
                      @csrf
                      <button type="submit" class="rounded-lg border border-brand-border px-2.5 py-1 text-xs font-medium text-brand-deep hover:bg-brand-soft">
                        {{ __('billing::messages.table.cancel_payment') }}
                      </button>
                    </form>
                  </div>
                @elseif ($row->state === BillingRowState::AwaitingConfirmation && $row->paymentId !== null)
                  <form method="POST" action="{{ route('payments.confirm', $row->paymentId) }}" class="inline">
                    @csrf
                    @if ($row->isRegistration)<input type="hidden" name="activate" value="1">@endif
                    <button type="submit" class="rounded-lg bg-strong px-3 py-1.5 text-xs font-medium text-on-strong hover:bg-strong">
                      {{ $row->isRegistration ? __('billing::messages.table.confirm_activate') : __('billing::messages.table.confirm_payment') }}
                    </button>
                  </form>
                @elseif ($row->state === BillingRowState::AwaitingActivation)
                  <form method="POST" action="{{ route('players.activate', $row->playerId) }}" class="inline">
                    @csrf
                    <button type="submit" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-amber-700">
                      {{ __('billing::messages.table.activate_account') }}
                    </button>
                  </form>
                @elseif ($row->state === BillingRowState::Paid)
                  <div class="inline-flex items-center gap-1.5">
                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-800">{{ __('billing::messages.table.paid_badge') }}</span>
                    @if ($row->paymentId !== null)
                      <a href="{{ route('payments.receipt', $row->paymentId) }}" target="_blank" class="rounded-lg border border-line px-2 py-1 text-xs text-content-secondary hover:bg-surface-muted">{{ __('billing::messages.receipt.print') }}</a>
                    @endif
                  </div>
                @elseif ($row->state === BillingRowState::Late && $row->subscriptionId !== null)
                  <form method="POST" action="{{ route('subscriptions.remind', $row->subscriptionId) }}" class="inline">
                    @csrf
                    <button type="submit" @disabled($row->cooldownActive) class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50 disabled:opacity-50">
                      {{ $row->cooldownActive ? __('billing::messages.table.late_reminded', ['days' => $row->daysLate]) : __('billing::messages.table.late_remind', ['days' => $row->daysLate]) }}
                    </button>
                  </form>
                @elseif ($row->state === BillingRowState::SuspendedLate)
                  <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-medium text-rose-800">{{ __('billing::messages.table.late_suspended', ['days' => $row->daysLate]) }}</span>
                @elseif ($row->state === BillingRowState::Frozen)
                  <form method="POST" action="{{ route('subscriptions.unfreeze', $row->id) }}" class="inline">
                    @csrf @method('DELETE')
                    <button type="submit" class="rounded-lg border border-sky-200 px-3 py-1.5 text-xs font-medium text-sky-800 hover:bg-sky-50">
                      {{ __('billing::messages.table.frozen_until', ['date' => $row->frozenUntil?->format('Y-m-d')]) }}
                    </button>
                  </form>
                @else
                  <span class="rounded-full bg-surface-muted px-2.5 py-1 text-xs font-medium text-content-muted">{{ __('billing::messages.table.expired_badge') }}</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if ($rows->hasPages())
      <div class="border-t border-divider px-5 py-3">{{ $rows->links() }}</div>
    @endif
  @endif
</div>
