@use('App\Modules\Billing\Enums\SubscriptionDisplay')
@use('App\Modules\Players\Enums\PlayerStatus')
@use('App\Modules\Players\Support\PlayerAge')
@use('App\Modules\Shared\Support\Format')

@php
  $ageLabel = PlayerAge::label(PlayerAge::years($player->birth_date));
  $initials = mb_strtoupper(mb_substr(trim($player->name), 0, 2));
  $metaParts = array_filter([
    $ageLabel,
    $player->position ? __($player->position->labelKey()) : null,
    $player->team?->name,
    $player->team?->coach ? __('players::profile.header.coach_prefix', ['name' => $player->team->coach->name]) : null,
    $player->joined_at ? __('players::profile.header.joined_prefix', ['date' => Format::date($player->joined_at, 'M Y')]) : null,
  ]);
@endphp

<div class="rounded-card border border-ink-line bg-ink p-6 text-on-ink">
  <div class="flex flex-wrap items-start justify-between gap-5">
    <div class="flex min-w-0 items-center gap-4">
      <div class="relative shrink-0">
        <x-ui::avatar :initials="$initials" tone="ink" size="lg" class="size-16 text-[20px]" />
        @if ($player->jersey_number !== null)
          <span class="absolute -bottom-1 -end-1 flex h-6 min-w-6 items-center justify-center rounded-full border-2 border-ink bg-brand px-1.5 text-[11px] font-extrabold text-on-brand">
            {{ $player->jersey_number }}
          </span>
        @endif
      </div>

      <div class="min-w-0 space-y-2">
        <h2 class="truncate font-heading text-[22px] font-extrabold text-on-ink">
          {{ $player->name }}
        </h2>

        <p class="text-[13.5px] text-on-ink-soft">
          {{ implode(' · ', $metaParts) }}
        </p>

        <div class="flex flex-wrap items-center gap-2 pt-0.5">
          <x-players::status-badge :status="$player->status" />

          @if ($billing['state'] === SubscriptionDisplay::Paid && $billing['planName'] && $billing['periodEnd'])
            <x-ui::badge variant="success">
              {{ __('billing::messages.paid_until', [
                'plan' => $billing['planName'],
                'date' => Format::date($billing['periodEnd'], 'M j'),
              ]) }}
            </x-ui::badge>
          @else
            <x-players::subscription-badge :billing="$billing" />
          @endif

          @foreach ($headerBadges ?? [] as $headerBadge)
            <x-ui::badge :variant="$headerBadge['variant']">
              {{ $headerBadge['label'] }}
            </x-ui::badge>
          @endforeach
        </div>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      @if ($canAccessPos ?? false)
        <x-ui::button :href="route('pos.index', ['player' => $player->id])" variant="primary" size="sm">
          {{ __('pos::messages.record_payment') }}
        </x-ui::button>
      @endif

      <x-ui::button :href="route('players.edit', $player)" variant="outline" size="sm">
        {{ __('players::profile.header.edit_data') }}
      </x-ui::button>

      <form method="POST" action="{{ route('players.password.reset', $player) }}">
        @csrf
        <x-ui::button type="submit" variant="outline" size="sm">
          {{ __('players::profile.header.reset_password') }}
        </x-ui::button>
      </form>

      @if ($player->isInjured())
        <form method="POST" action="{{ route('players.injury.update', $player) }}">
          @csrf
          <input type="hidden" name="injured_until" value="">
          <x-ui::button type="submit" variant="outline" size="sm">
            {{ __('players::profile.header.clear_injury') }}
          </x-ui::button>
        </form>
      @else
        <x-ui::button
          type="button"
          variant="outline"
          size="sm"
          x-data
          x-on:click="$dispatch('open-modal', 'mark-injured-modal')"
        >
          {{ __('players::profile.header.mark_injured') }}
        </x-ui::button>
      @endif

      @if (($canManageSubscriptions ?? false) && $player->status === PlayerStatus::Active)
        <x-ui::button
          type="button"
          variant="outline"
          size="sm"
          x-data
          x-on:click="$dispatch('open-modal', 'freeze-subscription-modal')"
        >
          {{ __('billing::messages.freeze.action') }}
        </x-ui::button>
      @elseif (($canManageSubscriptions ?? false) && $player->status === PlayerStatus::Frozen && ($activeFreeze ?? null) !== null)
        <form method="POST" action="{{ route('subscriptions.unfreeze', $activeFreeze) }}">
          @csrf
          @method('DELETE')
          <x-ui::button type="submit" variant="outline" size="sm">
            {{ __('billing::messages.freeze.unfreeze') }}
          </x-ui::button>
        </form>
      @endif

      @if ($player->status === PlayerStatus::Suspended)
        <form method="POST" action="{{ route('players.reactivate', $player) }}">
          @csrf
          <x-ui::button type="submit" variant="primary" size="sm">
            {{ __('players::profile.header.reactivate') }}
          </x-ui::button>
        </form>
      @elseif (in_array($player->status, [PlayerStatus::Active, PlayerStatus::Frozen], true))
        <x-ui::button
          type="button"
          variant="danger-outline"
          size="sm"
          x-data
          x-on:click="$dispatch('open-modal', 'suspend-player-modal')"
        >
          {{ __('players::profile.header.suspend') }}
        </x-ui::button>
      @endif
    </div>
  </div>
</div>

@if (($canManageSubscriptions ?? false) && $player->status === PlayerStatus::Active)
  @include('billing::partials.freeze-modal', [
      'player' => $player,
      'freezeMaxDays' => $freezeMaxDays ?? 30,
  ])
@endif
