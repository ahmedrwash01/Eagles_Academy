@use('App\Modules\Players\Enums\TransferType')
@use('App\Modules\Shared\Support\Format')

<x-ui::card :padded="false">
  <x-slot:header>
    <x-ui::section-title :title="__('players::profile.transfers.title')">
      <x-slot:actions>
        <x-ui::button
          type="button"
          variant="outline"
          size="sm"
          x-data
          x-on:click="$dispatch('open-modal', 'add-transfer-modal')"
        >
          <x-lucide-plus class="size-3.5" />
          <span>{{ __('players::profile.transfers.add') }}</span>
        </x-ui::button>
      </x-slot:actions>
    </x-ui::section-title>
  </x-slot:header>

  @if ($transfers->isEmpty())
    <p class="px-6 py-8 text-center text-[13.5px] text-content-muted">
      {{ __('players::profile.transfers.empty') }}
    </p>
  @else
    <div class="divide-y divide-divider">
      @foreach ($transfers as $transfer)
        <div class="px-6 py-3.5">
          <div class="flex items-center justify-between gap-3">
            <p class="text-[13.5px] font-semibold text-content">{{ $transfer->title }}</p>
            <span class="text-[12px] text-content-muted">{{ Format::date($transfer->occurred_on, 'j M Y') }}</span>
          </div>
          @if ($transfer->details || $transfer->toTeam)
            <p class="mt-1 text-[12.5px] text-content-secondary">
              @if ($transfer->toTeam)
                {{ $transfer->fromTeam ? $transfer->fromTeam->name . ' → ' : '' }}{{ $transfer->toTeam->name }}
              @endif
              @if ($transfer->details)
                {{ $transfer->toTeam ? ' · ' : '' }}{{ $transfer->details }}
              @endif
            </p>
          @endif
        </div>
      @endforeach
    </div>
  @endif

  <x-ui::modal name="add-transfer-modal" :title="__('players::profile.transfers.modal_title')">
    <form method="POST" action="{{ route('players.transfers.store', $player) }}" x-data="{ type: 'team_change' }" class="space-y-4">
      @csrf
      <x-ui::field :label="__('players::profile.transfers.type')" for="transfer-type" required>
        <x-ui::select id="transfer-type" name="type" x-model="type">
          @foreach (TransferType::cases() as $transferType)
            <option value="{{ $transferType->value }}">{{ __($transferType->labelKey()) }}</option>
          @endforeach
        </x-ui::select>
      </x-ui::field>

      <x-ui::field :label="__('players::profile.transfers.entry_title')" for="transfer-title" required>
        <x-ui::input id="transfer-title" name="title" required />
      </x-ui::field>

      <x-ui::field :label="__('players::profile.transfers.to_team')" for="transfer-team" x-show="type === 'team_change'">
        <x-ui::select id="transfer-team" name="to_team_id" :placeholder="__('shared::ui.select_placeholder')">
          @foreach ($teams as $team)
            <option value="{{ $team->id }}">{{ $team->name }}</option>
          @endforeach
        </x-ui::select>
      </x-ui::field>

      <x-ui::field :label="__('players::profile.transfers.occurred_on')" for="transfer-date" required>
        <x-ui::input id="transfer-date" name="occurred_on" type="date" :value="now()->toDateString()" required />
      </x-ui::field>

      <x-ui::field :label="__('players::profile.transfers.details')" for="transfer-details">
        <x-ui::textarea id="transfer-details" name="details" rows="2" />
      </x-ui::field>

      <div class="flex justify-end gap-2 pt-2">
        <x-ui::button variant="outline" x-on:click="$dispatch('close-modal', 'add-transfer-modal')">{{ __('shared::ui.cancel') }}</x-ui::button>
        <x-ui::button type="submit" variant="primary">{{ __('shared::ui.confirm') }}</x-ui::button>
      </div>
    </form>
  </x-ui::modal>
</x-ui::card>
