<x-ui::card>
  <x-slot:header>
    <h2 class="font-heading text-[17px] font-extrabold text-content">{{ __('players::messages.fields.section_guardian') }}</h2>
  </x-slot:header>

  <div  
    data-guardian-config="{{ json_encode([
      'endpoint' => route('players.guardian-lookup'),
      'initialPhone' => (string) old('guardian_phone', $player?->guardian?->phone ?? ''),
      'initialName' => (string) old('guardian_name', $player?->guardian?->name ?? ''),
      'initialAddress' => (string) old('guardian_address', $player?->guardian?->address ?? ''),
    ]) }}"
    x-data="guardianLookup(JSON.parse($el.dataset.guardianConfig))"
    class="space-y-4"
  >
    <template x-if="found">
      <x-ui::alert variant="info">
        <p class="font-semibold">{{ __('players::messages.fields.guardian_found_banner') }}</p>
        <template x-if="linkedPlayers.length > 0">
          <p class="mt-1 text-[12.5px]">
            <span>{{ __('players::messages.fields.guardian_linked_players') }}</span>
            <span x-text="linkedPlayers.join('، ')"></span>
          </p>
        </template>
      </x-ui::alert>
    </template>

    <div class="grid gap-4 md:grid-cols-2">
      <x-ui::field :label="__('players::messages.fields.guardian_phone')" for="guardian_phone" :error="$errors->first('guardian_phone')" required>
        <x-ui::input
          id="guardian_phone"
          name="guardian_phone"
          x-model="phone"
          x-on:blur="lookup()"
          :invalid="$errors->has('guardian_phone')"
        />
      </x-ui::field>

      <x-ui::field :label="__('players::messages.fields.guardian_name')" for="guardian_name" :error="$errors->first('guardian_name')" required>
        <x-ui::input
          id="guardian_name"
          name="guardian_name"
          x-model="name"
          :invalid="$errors->has('guardian_name')"
        />
      </x-ui::field>

      <x-ui::field :label="__('players::messages.fields.guardian_address')" for="guardian_address" :error="$errors->first('guardian_address')" class="md:col-span-2">
        <x-ui::input
          id="guardian_address"
          name="guardian_address"
          x-model="address"
          :invalid="$errors->has('guardian_address')"
        />
      </x-ui::field>
    </div>
  </div>
</x-ui::card>
