@use('App\Modules\Billing\Enums\PaymentPurpose')
@use('App\Modules\Billing\Enums\PaymentStatus')

@if ($reviewPayment !== null)
  @php
    $latestProof = $reviewPayment->proofs->first();
    $guardian = $reviewPayment->player?->guardian;
    $mismatch = $latestProof !== null && bccomp((string) $latestProof->amount_claimed, (string) $reviewPayment->amount, 2) !== 0;
  @endphp
  <div class="rounded-2xl border border-line bg-surface p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-divider pb-3">
      <div>
        <h3 class="text-base font-bold text-content">{{ __('billing::messages.review.title', ['id' => $reviewPayment->id]) }}</h3>
        <p class="text-xs text-content-muted">
          {{ $reviewPayment->player?->name ?? '—' }}
          @if ($guardian?->phone)
            · <a href="https://wa.me/{{ preg_replace('/\D+/', '', $guardian->phone) }}" target="_blank" class="text-brand hover:underline" dir="ltr">{{ $guardian->phone }}</a>
          @endif
        </p>
      </div>
      <a href="{{ route('subscriptions.index', ['tab' => $tab]) }}" class="rounded-lg border border-line px-3 py-1 text-xs font-medium text-content-secondary hover:bg-surface-muted">{{ __('billing::messages.review.close') }}</a>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
      <div class="space-y-3 text-xs">
        <div class="rounded-xl border border-line bg-surface-muted p-3 space-y-1">
          <div><span class="text-content-muted">{{ __('billing::messages.review.expected_amount') }}:</span> <strong class="text-content">{{ number_format((float) $reviewPayment->amount, 2) }}</strong></div>
          <div><span class="text-content-muted">{{ __('billing::messages.review.account') }}:</span> <strong class="text-content">{{ $reviewPayment->paymentAccount?->provider_label ?? __($reviewPayment->method->labelKey()) }}</strong> @if ($reviewPayment->paymentAccount) (<span dir="ltr">{{ $reviewPayment->paymentAccount->account_identifier }}</span>) @endif</div>
          @if ($latestProof !== null)
            <div><span class="text-content-muted">{{ __('billing::messages.review.claimed_amount') }}:</span> <strong class="text-content">{{ number_format((float) $latestProof->amount_claimed, 2) }}</strong> · {{ $latestProof->paid_on->format('Y-m-d') }}</div>
            @if ($latestProof->reference_number) <div><span class="text-content-muted">{{ __('billing::messages.review.reference') }}:</span> <span dir="ltr">{{ $latestProof->reference_number }}</span></div> @endif
            @if ($latestProof->payer_name) <div><span class="text-content-muted">{{ __('billing::messages.review.payer') }}:</span> {{ $latestProof->payer_name }}</div> @endif
          @endif
        </div>

        @if ($mismatch)
          <x-ui::alert variant="warning">{{ __('billing::messages.review.amount_mismatch_warning') }}</x-ui::alert>
        @endif
        @if ($latestProof?->duplicate_of_proof_id !== null)
          <x-ui::alert variant="danger-outline">{{ __('billing::messages.review.duplicate_warning') }}</x-ui::alert>
        @endif

        @if ($reviewPayment->status === PaymentStatus::UnderReview && $latestProof !== null)
          <form method="POST" action="{{ route('payments.proofs.approve', $reviewPayment) }}" x-data class="space-y-2.5 rounded-xl border border-line p-3">
            @csrf
            <label class="flex items-center gap-2 text-xs font-medium text-content">
              <input type="checkbox" name="verified_in_account" value="1" required class="rounded" />
              <span>{{ __('billing::messages.review.verified_checkbox') }}</span>
            </label>
            @if ($mismatch)
              <label class="flex items-center gap-2 text-xs text-content-secondary">
                <input type="checkbox" name="confirm_amount_mismatch" value="1" required class="rounded" />
                <span>{{ __('billing::messages.review.confirm_mismatch_checkbox') }}</span>
              </label>
            @endif
            <input type="text" name="statement_reference" placeholder="{{ __('billing::messages.review.statement_ref_placeholder') }}" class="w-full rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-content" />
            @if ($latestProof->duplicate_of_proof_id !== null)
              <input type="text" name="duplicate_override_reason" placeholder="{{ __('billing::messages.review.duplicate_override_placeholder') }}" class="w-full rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-content" />
            @endif
            <input type="hidden" name="activate_player" x-ref="activateInput" value="0">
            <div class="flex flex-wrap gap-2">
              @if ($reviewPayment->purpose === PaymentPurpose::Registration && $activateOnApproval)
                <x-ui::button type="submit" x-on:click="$refs.activateInput.value = '1'" size="sm">{{ __('billing::messages.review.approve_and_activate') }}</x-ui::button>
              @endif
              <x-ui::button type="submit" x-on:click="$refs.activateInput.value = '0'" size="sm" variant="secondary">{{ __('billing::messages.review.approve') }}</x-ui::button>
            </div>
          </form>

          <form method="POST" action="{{ route('payments.proofs.reject', $reviewPayment) }}" class="space-y-2 rounded-xl border border-brand-border bg-brand-soft p-3">
            @csrf
            <select name="reason" class="w-full rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-content">
              @foreach ($rejectionReasons as $reason)
                <option value="{{ $reason->value }}">{{ __($reason->labelKey()) }}</option>
              @endforeach
            </select>
            <input type="text" name="note" placeholder="{{ __('billing::messages.review.reject_note_placeholder') }}" class="w-full rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-content" />
            <x-ui::button type="submit" size="sm" variant="danger-outline">{{ __('billing::messages.review.reject') }}</x-ui::button>
          </form>
        @elseif (in_array($reviewPayment->status, [PaymentStatus::AwaitingProof, PaymentStatus::Rejected], true))
          <form method="POST" action="{{ route('payments.proofs.store', $reviewPayment) }}" enctype="multipart/form-data" class="space-y-2 rounded-xl border border-line p-3">
            @csrf
            <div class="font-semibold text-content">{{ __('billing::messages.review.attach_proof') }}</div>
            <input type="file" name="file" accept="image/jpeg,image/png,image/webp,application/pdf" required class="w-full text-xs text-content" />
            <div class="grid gap-2 sm:grid-cols-2">
              <input type="number" step="0.01" name="amount_claimed" value="{{ $reviewPayment->amount }}" required class="rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-content" />
              <input type="date" name="paid_on" value="{{ now()->toDateString() }}" required class="rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-content" />
            </div>
            <input type="text" name="reference_number" placeholder="{{ __('billing::messages.review.reference') }}" class="w-full rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-content" />
            <x-ui::button type="submit" size="sm">{{ __('billing::messages.review.submit_proof') }}</x-ui::button>
          </form>
        @endif
      </div>

      <div class="space-y-3" x-data="{ zoomed: false }">
        @if ($latestProof !== null && $latestProof->file_path !== '')
          <div class="rounded-xl border border-line bg-surface-muted p-3 space-y-2">
            <div class="flex items-center justify-between text-xs">
              <span class="font-semibold text-content">{{ __('billing::messages.review.proof_preview') }} (#{{ $latestProof->attempt }})</span>
              @if ($latestProof->mime !== 'application/pdf')
                <button type="button" x-on:click="zoomed = !zoomed" class="text-brand hover:underline" x-text="zoomed ? '{{ __('billing::messages.review.zoom_out') }}' : '{{ __('billing::messages.review.zoom_in') }}'"></button>
              @endif
            </div>
            @if ($latestProof->mime === 'application/pdf')
              <iframe src="{{ route('payment-proofs.file', $latestProof) }}" class="h-80 w-full rounded-lg border border-line"></iframe>
            @else
              <img src="{{ route('payment-proofs.file', $latestProof) }}" alt="Proof" :class="zoomed ? 'max-h-none w-full' : 'max-h-72 mx-auto'" class="rounded-lg object-contain" />
            @endif
          </div>
        @endif

        @if ($reviewPayment->proofs->isNotEmpty())
          <div class="rounded-xl border border-line p-3 text-xs space-y-1.5">
            <div class="font-semibold text-content">{{ __('billing::messages.review.attempts_history') }}</div>
            @foreach ($reviewPayment->proofs as $attemptRow)
              <div class="flex items-center justify-between border-t border-divider pt-1.5 text-content-secondary">
                <span>#{{ $attemptRow->attempt }} · {{ number_format((float) $attemptRow->amount_claimed, 2) }} · {{ $attemptRow->submitted_at->format('Y-m-d H:i') }}</span>
                <span>{{ $attemptRow->decision?->value ?? __('billing::messages.row_states.under_review') }}</span>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </div>
  </div>
@endif
