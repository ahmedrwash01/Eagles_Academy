<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6">
  @csrf
  @if ($method !== 'POST')
    @method($method)
  @endif

  @include('players::partials.form-player', [
    'player' => $player,
    'teams' => $teams,
    'kitSizes' => $kitSizes,
    'positions' => $positions,
  ])

  @include('players::partials.form-guardian', ['player' => $player])

  @include('players::partials.form-certificate', [
    'player' => $player,
    'certificateRequired' => $certificateRequired,
  ])

  @if ($player === null)
    <x-ui::card>
      <x-slot:header>
        <h2 class="font-heading text-[17px] font-extrabold text-content">{{ __('players::messages.fields.section_account') }}</h2>
      </x-slot:header>

      <input type="hidden" name="activate_now" value="0">
      <x-ui::checkbox
        name="activate_now"
        value="1"
        :checked="(bool) old('activate_now', true)"
        :label="__('players::messages.fields.activate_now')"
      />
    </x-ui::card>
  @endif

  <div class="flex items-center justify-end gap-3">
    <x-ui::button :href="$player ? route('players.show', $player) : route('players.index')" variant="outline">
      {{ __('shared::ui.cancel') }}
    </x-ui::button>
    <x-ui::button type="submit" variant="primary">
      {{ $player ? __('players::messages.update_player') : __('players::messages.save_player') }}
    </x-ui::button>
  </div>
</form>
