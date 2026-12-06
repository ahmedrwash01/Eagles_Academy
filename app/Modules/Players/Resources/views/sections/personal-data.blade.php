<x-ui::card>
  <x-slot:header>
    <x-ui::section-title :title="__('players::profile.personal.title')" />
  </x-slot:header>

  <dl class="space-y-3 text-[13.5px]">
    <div class="flex items-center justify-between gap-3">
      <dt class="text-content-muted">{{ __('players::profile.personal.age') }}</dt>
      <dd class="font-semibold text-content">{{ $ageLabel }}</dd>
    </div>

    <div class="flex items-center justify-between gap-3">
      <dt class="text-content-muted">{{ __('players::profile.personal.position') }}</dt>
      <dd class="font-semibold text-content">
        {{ $player->position ? __($player->position->labelKey()) : __('players::messages.no_position') }}
      </dd>
    </div>

    <div class="flex items-center justify-between gap-3">
      <dt class="text-content-muted">{{ __('players::profile.personal.address') }}</dt>
      <dd class="font-semibold text-content">{{ $player->guardian->address ?? '—' }}</dd>
    </div>

    <div class="flex items-center justify-between gap-3">
      <dt class="text-content-muted">{{ __('players::profile.personal.guardian_name') }}</dt>
      <dd class="font-semibold text-content">{{ $player->guardian->name }}</dd>
    </div>

    <div class="flex items-center justify-between gap-3">
      <dt class="text-content-muted">{{ __('players::profile.personal.guardian_phone') }}</dt>
      <dd class="font-semibold text-content tabular-nums">{{ $player->guardian->phone }}</dd>
    </div>

    <div class="flex items-center justify-between gap-3">
      <dt class="text-content-muted">{{ __('players::profile.personal.training_days') }}</dt>
      <dd class="font-semibold text-content">{{ $trainingLabel }}</dd>
    </div>
  </dl>

  @if ($siblings->isNotEmpty())
    <div class="mt-4 rounded-control border border-line bg-surface-muted/60 px-3.5 py-2.5 text-[12.5px] text-content-secondary">
      <span>{{ __('players::profile.personal.linked_account') }}</span>
      @foreach ($siblings as $sibling)
        <a href="{{ route('players.show', $sibling) }}" class="font-semibold text-brand hover:underline">
          {{ $sibling->name }}
        </a>@if (! $loop->last)<span>, </span>@endif
      @endforeach
    </div>
  @endif

  <div class="mt-4 border-t border-line pt-4">
    <div class="flex items-center justify-between gap-2 mb-2.5">
      <span class="text-[13px] font-semibold text-content">{{ __('players::profile.app_login.title') }}</span>
      <x-ui::badge :variant="$player->can_login ? 'success' : 'neutral'">
        {{ $player->can_login ? __('players::profile.app_login.enabled') : __('players::profile.app_login.disabled') }}
      </x-ui::badge>
    </div>

    @if (session('player_temporary_password'))
      <div class="mb-3 rounded-control border border-amber-300 bg-amber-50 px-3 py-2 text-[12.5px] text-amber-900">
        {{ __('players::profile.app_login.temp_password_hint', ['phone' => session('player_login_phone'), 'password' => session('player_temporary_password')]) }}
      </div>
    @endif

    @if ($player->can_login)
      <div class="flex flex-wrap items-center justify-between gap-2 text-[12.5px]">
        <span class="text-content-muted tabular-nums">{{ __('players::profile.app_login.phone_label') }}: <strong class="text-content">{{ $player->player_phone }}</strong></span>
        <div class="flex items-center gap-2">
          <form method="POST" action="{{ route('players.app-login.reset', $player) }}">
            @csrf
            <x-ui::button type="submit" size="sm" variant="secondary">{{ __('players::profile.app_login.reset_password') }}</x-ui::button>
          </form>
          <form method="POST" action="{{ route('players.app-login.update', $player) }}">
            @csrf
            <input type="hidden" name="action" value="disable">
            <x-ui::button type="submit" size="sm" variant="ghost">{{ __('players::profile.app_login.disable') }}</x-ui::button>
          </form>
        </div>
      </div>
    @else
      <form method="POST" action="{{ route('players.app-login.update', $player) }}" class="flex flex-wrap items-center gap-2">
        @csrf
        <input type="hidden" name="action" value="enable">
        <input
          type="text"
          name="player_phone"
          value="{{ old('player_phone', $player->player_phone) }}"
          placeholder="{{ __('players::profile.app_login.phone_placeholder') }}"
          class="h-9 flex-1 min-w-[140px] rounded-control border border-line bg-surface px-3 text-[13px] text-content tabular-nums focus:border-brand focus:outline-none"
        >
        <x-ui::button type="submit" size="sm">{{ __('players::profile.app_login.enable') }}</x-ui::button>
      </form>
      @error('player_phone')
        <p class="mt-1 text-[12px] text-danger">{{ $message }}</p>
      @enderror
    @endif
  </div>
</x-ui::card>
