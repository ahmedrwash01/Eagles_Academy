@php
  $badgeVariant = match ($state) {
    'reviewed' => 'success',
    'pending_review' => 'warning',
    'expired' => 'red',
    default => 'neutral',
  };
@endphp

<x-ui::card>
  <x-slot:header>
    <x-ui::section-title :title="__('players::profile.certificate.title')">
      <x-slot:actions>
        <x-ui::badge :variant="$badgeVariant">
          {{ __("players::profile.certificate.states.{$state}") }}
        </x-ui::badge>
      </x-slot:actions>
    </x-ui::section-title>
  </x-slot:header>

  @if ($state === 'missing')
    <p class="py-6 text-center text-[13.5px] text-content-muted">
      {{ __('players::profile.certificate.empty') }}
    </p>
  @else
    <div class="space-y-4">
      <img
        src="{{ route('players.health-certificate.show', $player) }}"
        alt="{{ __('players::profile.certificate.title') }}"
        class="h-44 w-full rounded-control border border-line bg-surface-muted object-cover"
      >

      <p class="text-[12.5px] text-content-muted">
        @if ($uploadedLabel)
          {{ __('players::profile.certificate.uploaded_at', ['date' => $uploadedLabel]) }}
        @endif
        @if ($uploadedLabel && $expiresLabel) · @endif
        @if ($expiresLabel)
          {{ __('players::profile.certificate.valid_until', ['date' => $expiresLabel]) }}
        @endif
      </p>

      <div class="flex flex-wrap items-center gap-2">
        <x-ui::button
          type="button"
          variant="outline"
          size="sm"
          x-data
          x-on:click="$dispatch('open-modal', 'profile-cert-modal')"
        >
          {{ __('players::profile.certificate.view_full') }}
        </x-ui::button>

        @if ($state !== 'reviewed')
          <form method="POST" action="{{ route('players.health-certificate.review', $player) }}">
            @csrf
            <x-ui::button type="submit" variant="primary" size="sm">
              {{ __('players::profile.certificate.mark_reviewed') }}
            </x-ui::button>
          </form>
        @endif

        <form method="POST" action="{{ route('players.health-certificate.request-update', $player) }}">
          @csrf
          <x-ui::button type="submit" variant="ghost" size="sm">
            {{ __('players::profile.certificate.request_update') }}
          </x-ui::button>
        </form>
      </div>
    </div>

    <x-ui::modal name="profile-cert-modal" :title="__('players::profile.certificate.title')" max-width="max-w-2xl">
      <img
        src="{{ route('players.health-certificate.show', $player) }}"
        alt="{{ __('players::profile.certificate.title') }}"
        class="max-h-[75vh] w-full rounded-control object-contain bg-surface-muted"
      >
    </x-ui::modal>
  @endif
</x-ui::card>
