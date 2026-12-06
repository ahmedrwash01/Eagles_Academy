@props(['competition', 'teams'])

@php
    $isEdit = $competition !== null;
    $action = $isEdit ? route('content.tournaments.update', $competition) : route('content.tournaments.store');
    $selectedTeamIds = old('team_ids', $competition?->teams->pluck('id')->all() ?? []);
@endphp

<x-ui::card>
    <h2 class="mb-3 text-base font-bold text-text-primary">{{ $isEdit ? __('tournaments::messages.sections.details') : __('tournaments::messages.actions.new_competition') }}</h2>
    <form method="POST" action="{{ $action }}" class="space-y-3">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <x-ui::field :label="__('tournaments::messages.fields.name_ar')" :error="$errors->first('name_ar')" required>
                <x-ui::input name="name_ar" :value="old('name_ar', $competition?->name_ar)" required />
            </x-ui::field>
            <x-ui::field :label="__('tournaments::messages.fields.name_en')" :error="$errors->first('name_en')" required>
                <x-ui::input name="name_en" :value="old('name_en', $competition?->name_en)" dir="ltr" required />
            </x-ui::field>
            <x-ui::field :label="__('tournaments::messages.fields.season')" :error="$errors->first('season')">
                <x-ui::input name="season" :value="old('season', $competition?->season)" dir="ltr" />
            </x-ui::field>
            <x-ui::field :label="__('tournaments::messages.fields.status')" required>
                <select name="status" class="w-full rounded-lg border border-border-default bg-surface-base px-3 py-2 text-sm">
                    <option value="active" @selected(old('status', $competition?->status ?? 'active') === 'active')>{{ __('tournaments::messages.statuses.active') }}</option>
                    <option value="finished" @selected(old('status', $competition?->status) === 'finished')>{{ __('tournaments::messages.statuses.finished') }}</option>
                </select>
            </x-ui::field>
        </div>

        <x-ui::field :label="__('tournaments::messages.fields.teams')">
            <div class="flex flex-wrap gap-3">
                @foreach ($teams as $team)
                    <label class="inline-flex items-center gap-1.5 text-xs">
                        <input type="checkbox" name="team_ids[]" value="{{ $team->id }}" @checked(in_array($team->id, $selectedTeamIds))>
                        <span>{{ $team->name }}</span>
                    </label>
                @endforeach
            </div>
        </x-ui::field>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $competition?->is_published ?? true))>
            <span>{{ __('tournaments::messages.fields.is_published') }}</span>
        </label>

        <div class="flex items-center justify-between pt-2">
            <x-ui::button type="submit" variant="primary" size="sm">{{ __('tournaments::messages.actions.save_details') }}</x-ui::button>
            @if ($isEdit)
                <x-ui::button type="submit" form="delete-comp-{{ $competition->id }}" variant="danger" size="sm">{{ __('tournaments::messages.actions.delete') }}</x-ui::button>
            @endif
        </div>
    </form>

    @if ($isEdit)
        <form id="delete-comp-{{ $competition->id }}" method="POST" action="{{ route('content.tournaments.destroy', $competition) }}" class="hidden">@csrf @method('DELETE')</form>
    @endif
</x-ui::card>
