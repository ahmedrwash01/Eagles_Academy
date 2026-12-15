<x-ui::card :padded="false">
  <x-slot:header>
    <x-ui::section-title :title="__('dashboard::messages.pending.title')">
      <x-slot:actions>
        <a
          href="{{ route('players.index', ['status' => 'pending']) }}"
          class="inline-flex items-center gap-1 text-[13px] font-semibold text-brand hover:underline"
        >
          <span>{{ __('dashboard::messages.pending.view_all', ['count' => $totalPending]) }}</span>
          <x-lucide-chevron-right class="size-4 rtl-flip" />
        </a>
      </x-slot:actions>
    </x-ui::section-title>
  </x-slot:header>

  <div x-data="{ certUrl: '', activateUrl: '', rejectUrl: '', playerName: '' }">
    @if ($items->isEmpty())
      <p class="px-6 py-10 text-center text-[13.5px] text-content-muted">
        {{ __('dashboard::messages.pending.empty') }}
      </p>
    @else
      <div class="divide-y divide-divider">
        @foreach ($items as $row)
          @php
            $player = $row['player'];
            $paymentBadge = match ($row['paymentState']) {
              'paid' => ['success', __('dashboard::messages.pending.payment_paid')],
              'under_review' => ['warning', __('dashboard::messages.pending.payment_under_review')],
              'awaiting_proof' => ['neutral', __('dashboard::messages.pending.payment_awaiting_proof')],
              'proof_rejected' => ['soft-red', __('dashboard::messages.pending.payment_proof_rejected')],
              'cash_academy' => ['warning', __('dashboard::messages.pending.payment_cash_academy')],
              default => ['soft-red', __('dashboard::messages.pending.payment_unpaid')],
            };
          @endphp
          <div class="flex flex-col gap-2.5 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0 space-y-1">
              <div class="flex flex-wrap items-center gap-2">
                <p class="font-semibold text-[14px] text-content">{{ $player->name }}</p>
                <x-ui::badge :variant="$paymentBadge[0]">{{ $paymentBadge[1] }}</x-ui::badge>
              </div>
              <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[12px] text-content-muted">
                <span>{{ __('dashboard::messages.pending.age_years', ['age' => $row['age']]) }}</span>
                <span>·</span>
                <span dir="ltr" class="tabular-nums">{{ $player->guardian->phone }}</span>
                <span>·</span>
                @if ($player->health_certificate_path)
                  <button
                    type="button"
                    class="font-semibold text-brand hover:underline cursor-pointer"
                    data-url="{{ route('players.health-certificate.show', $player) }}"
                    x-on:click="certUrl = $el.dataset.url; $dispatch('open-modal', 'health-cert-modal')"
                  >
                    {{ __('dashboard::messages.pending.view_photo') }}
                  </button>
                @else
                  <span class="text-content-hint">{{ __('dashboard::messages.pending.no_photo') }}</span>
                @endif
              </div>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
              @if ($row['paymentState'] === 'under_review' && $row['paymentId'] !== null)
                <x-ui::button
                  tag="a"
                  :href="route('subscriptions.index', ['review' => $row['paymentId']])"
                  variant="secondary"
                  size="sm"
                >
                  {{ __('dashboard::messages.pending.review_payment') }}
                </x-ui::button>
              @endif
              <x-ui::button
                variant="primary"
                size="sm"
                :data-url="route('players.activate', $player)"
                :data-name="$player->name"
                x-on:click="activateUrl = $el.dataset.url; playerName = $el.dataset.name; $dispatch('open-modal', 'activate-player-modal')"
              >
                {{ __('dashboard::messages.pending.activate') }}
              </x-ui::button>
              <x-ui::button
                variant="danger-outline"
                size="sm"
                :data-url="route('players.reject', $player)"
                :data-name="$player->name"
                x-on:click="rejectUrl = $el.dataset.url; playerName = $el.dataset.name; $dispatch('open-modal', 'reject-player-modal')"
              >
                {{ __('dashboard::messages.pending.reject') }}
              </x-ui::button>
            </div>
          </div>
        @endforeach
      </div>
    @endif

    <x-ui::modal name="health-cert-modal" :title="__('dashboard::messages.pending.cert_title')">
      <template x-if="certUrl">
        <img :src="certUrl" alt="{{ __('dashboard::messages.pending.cert_title') }}" class="max-h-96 w-full rounded-control object-contain bg-surface-muted">
      </template>
    </x-ui::modal>

    <x-ui::modal name="activate-player-modal" :title="__('dashboard::messages.pending.activate_title')">
      <p class="mb-4 font-semibold text-content" x-text="playerName"></p>
      <p>{{ __('dashboard::messages.pending.activate_confirm') }}</p>
      <x-slot:footer>
        <x-ui::button variant="outline" x-on:click="$dispatch('close-modal', 'activate-player-modal')">{{ __('shared::ui.cancel') }}</x-ui::button>
        <form method="POST" :action="activateUrl">
          @csrf
          <x-ui::button type="submit" variant="primary">{{ __('dashboard::messages.pending.activate') }}</x-ui::button>
        </form>
      </x-slot:footer>
    </x-ui::modal>

    <x-ui::modal name="reject-player-modal" :title="__('dashboard::messages.pending.reject_title')">
      <form method="POST" :action="rejectUrl" class="space-y-4">
        @csrf
        <p class="font-semibold text-content" x-text="playerName"></p>
        <x-ui::field :label="__('dashboard::messages.pending.reject_reason_label')" for="reject-reason">
          <x-ui::textarea id="reject-reason" name="reason" rows="3" :placeholder="__('dashboard::messages.pending.reject_reason_placeholder')" />
        </x-ui::field>
        <div class="flex justify-end gap-2 pt-2">
          <x-ui::button variant="outline" x-on:click="$dispatch('close-modal', 'reject-player-modal')">{{ __('shared::ui.cancel') }}</x-ui::button>
          <x-ui::button type="submit" variant="danger-outline">{{ __('dashboard::messages.pending.reject') }}</x-ui::button>
        </div>
      </form>
    </x-ui::modal>
  </div>
</x-ui::card>
