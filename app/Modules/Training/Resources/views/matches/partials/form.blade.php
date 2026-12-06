@props(['fixture' => null, 'prefillDate' => null, 'teams', 'pitches', 'competitions', 'defaultMinutes'])

@php
  $initialOpponentType = old('opponent_type', ($fixture?->opponent_team_id !== null) ? 'academy' : 'external');
  $dateVal = old('date', $fixture?->kickoff_at->toDateString() ?? $prefillDate ?? now()->toDateString());
  $timeVal = old('start_time', $fixture?->kickoff_at->format('H:i') ?? '16:00');
  $durationVal = old('duration_minutes', $fixture?->duration_minutes ?? $defaultMinutes);
@endphp

<x-ui::card x-data="{ opponentType: '{{ $initialOpponentType }}' }">
  <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <x-ui::field :label="__('training::messages.matches.fields.team')" name="team_id" required>
      <x-ui::select name="team_id" required>
        <option value="">—</option>
        @foreach ($teams as $team)
          <option value="{{ $team->id }}" @selected((int) old('team_id', $fixture?->team_id) === $team->id)>
            {{ $team->name }}
          </option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <x-ui::field :label="__('training::messages.matches.fields.opponent_type')" name="opponent_type" required>
      <x-ui::select name="opponent_type" x-model="opponentType">
        <option value="external">{{ __('training::messages.matches.opponent_external') }}</option>
        <option value="academy">{{ __('training::messages.matches.opponent_academy') }}</option>
      </x-ui::select>
    </x-ui::field>

    <div x-show="opponentType === 'external'" x-cloak>
      <x-ui::field :label="__('training::messages.matches.fields.opponent')" name="opponent">
        <x-ui::input name="opponent" :value="old('opponent', $fixture?->opponent)" />
      </x-ui::field>
    </div>

    <div x-show="opponentType === 'academy'" x-cloak>
      <x-ui::field :label="__('training::messages.matches.fields.opponent_team')" name="opponent_team_id">
        <x-ui::select name="opponent_team_id">
          <option value="">—</option>
          @foreach ($teams as $team)
            <option value="{{ $team->id }}" @selected((int) old('opponent_team_id', $fixture?->opponent_team_id) === $team->id)>
              {{ $team->name }}
            </option>
          @endforeach
        </x-ui::select>
      </x-ui::field>
    </div>

    <x-ui::field :label="__('training::messages.matches.fields.competition')" name="competition_id">
      <x-ui::select name="competition_id">
        <option value="">{{ __('training::messages.matches.fields.no_competition') }}</option>
        @foreach ($competitions as $competition)
          <option value="{{ $competition->id }}" @selected((int) old('competition_id', $fixture?->competition_id) === $competition->id)>
            {{ $competition->name }}
          </option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <x-ui::field :label="__('training::messages.matches.fields.date')" name="date" required>
      <x-ui::input type="date" name="date" dir="ltr" :value="$dateVal" required />
    </x-ui::field>

    <x-ui::field :label="__('training::messages.matches.fields.start_time')" name="start_time" required>
      <x-ui::input type="time" name="start_time" dir="ltr" :value="$timeVal" required />
    </x-ui::field>

    <x-ui::field :label="__('training::messages.matches.fields.duration')" name="duration_minutes" required>
      <x-ui::input type="number" name="duration_minutes" dir="ltr" min="15" max="240" step="15" :value="$durationVal" required />
    </x-ui::field>

    <x-ui::field :label="__('training::messages.matches.fields.pitch')" name="pitch_id">
      <x-ui::select name="pitch_id">
        <option value="">{{ __('training::messages.matches.fields.away_pitch') }}</option>
        @foreach ($pitches as $pitch)
          <option value="{{ $pitch->id }}" @selected((int) old('pitch_id', $fixture?->pitch_id) === $pitch->id)>
            {{ $pitch->name }}
          </option>
        @endforeach
      </x-ui::select>
    </x-ui::field>

    <div class="md:col-span-2">
      <x-ui::field :label="__('training::messages.matches.fields.venue_note')" name="venue_note">
        <x-ui::input name="venue_note" :value="old('venue_note', $fixture?->venue_note)" />
      </x-ui::field>
    </div>
  </div>
</x-ui::card>
