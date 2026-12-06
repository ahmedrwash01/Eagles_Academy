<x-ui::card>
  <x-slot:header>
    <h2 class="font-heading text-[17px] font-extrabold text-content">{{ __('players::messages.fields.section_player') }}</h2>
  </x-slot:header>

  <div class="grid gap-4 md:grid-cols-2">
    <x-ui::field :label="__('players::messages.fields.name')" for="name" :error="$errors->first('name')" required>
      <x-ui::input id="name" name="name" :value="old('name', $player?->name)" :invalid="$errors->has('name')" />
    </x-ui::field>

    <x-ui::field :label="__('players::messages.fields.birth_date')" for="birth_date" :error="$errors->first('birth_date')" required>
      <x-ui::input id="birth_date" name="birth_date" type="date" :value="old('birth_date', $player?->birth_date?->format('Y-m-d'))" :invalid="$errors->has('birth_date')" />
    </x-ui::field>

    <x-ui::field :label="__('players::messages.fields.position')" for="position" :error="$errors->first('position')">
      <x-ui::select id="position" name="position" :placeholder="__('shared::ui.select_placeholder')" :invalid="$errors->has('position')">
        @foreach ($positions as $position)
          <option value="{{ $position->value }}" @selected(old('position', $player?->position?->value) === $position->value)>
            {{ __($position->labelKey()) }}
          </option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <x-ui::field :label="__('players::messages.fields.jersey_number')" for="jersey_number" :error="$errors->first('jersey_number')">
      <x-ui::input id="jersey_number" name="jersey_number" type="number" min="1" max="99" :value="old('jersey_number', $player?->jersey_number)" :invalid="$errors->has('jersey_number')" />
    </x-ui::field>

    <x-ui::field :label="__('players::messages.fields.team')" for="team_id" :error="$errors->first('team_id')">
      <x-ui::select id="team_id" name="team_id" :placeholder="__('shared::ui.select_placeholder')" :invalid="$errors->has('team_id')">
        @foreach ($teams as $team)
          <option value="{{ $team->id }}" @selected((string) old('team_id', $player?->team_id) === (string) $team->id)>
            {{ $team->name }}@if ($team->birth_year) ({{ $team->birth_year }})@endif
          </option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <x-ui::field :label="__('players::messages.fields.kit_size')" for="kit_size" :error="$errors->first('kit_size')">
      <x-ui::select id="kit_size" name="kit_size" :placeholder="__('shared::ui.select_placeholder')" :invalid="$errors->has('kit_size')">
        @foreach ($kitSizes as $size)
          <option value="{{ $size }}" @selected((string) old('kit_size', $player?->kit_size) === (string) $size)>
            {{ $size }}
          </option>
        @endforeach
      </x-ui::select>
    </x-ui::field>
  </div>
</x-ui::card>
