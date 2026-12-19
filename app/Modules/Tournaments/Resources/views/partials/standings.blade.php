@props(['competition', 'standings', 'teams'])

@php
    $initialRows = $standings->map(static fn ($r): array => [
        'team_name' => $r->team_name,
        'team_id' => $r->team_id ? (string) $r->team_id : '',
        'played' => $r->played,
        'won' => $r->won,
        'drawn' => $r->drawn,
        'lost' => $r->lost,
        'goals_for' => $r->goals_for,
        'goals_against' => $r->goals_against,
    ])->values()->all();
@endphp

<x-ui::card>
  <div
    data-rows="{{ json_encode($initialRows) }}"
    x-data="{
      rows: [],
      init() { this.rows = JSON.parse(this.$el.dataset.rows || '[]'); },
      addRow() { this.rows.push({ team_name: '', team_id: '', played: 0, won: 0, drawn: 0, lost: 0, goals_for: 0, goals_against: 0 }); },
      removeRow(i) { this.rows.splice(i, 1); },
    }"
  >
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-base font-bold text-text-primary">{{ __('tournaments::messages.sections.standings') }}</h3>
        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('content.tournaments.standings.sync', $competition) }}">
                @csrf
                <x-ui::button type="submit" variant="secondary" size="sm">{{ __('tournaments::messages.actions.sync_standings') }}</x-ui::button>
            </form>
            <x-ui::button type="button" variant="ghost" size="sm" @click="addRow()">{{ __('tournaments::messages.actions.add_row') }}</x-ui::button>
        </div>
    </div>

    <form method="POST" action="{{ route('content.tournaments.standings.update', $competition) }}">
        @csrf
        @method('PUT')
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="border-b border-border-subtle text-text-muted">
                        <th class="py-2 text-start">{{ __('tournaments::messages.fields.team') }}</th>
                        <th class="py-2">{{ __('tournaments::messages.fields.academy_team') }}</th>
                        <th class="py-2">{{ __('tournaments::messages.fields.played') }}</th>
                        <th class="py-2">{{ __('tournaments::messages.fields.won') }}</th>
                        <th class="py-2">{{ __('tournaments::messages.fields.drawn') }}</th>
                        <th class="py-2">{{ __('tournaments::messages.fields.lost') }}</th>
                        <th class="py-2">{{ __('tournaments::messages.fields.gf') }}</th>
                        <th class="py-2">{{ __('tournaments::messages.fields.ga') }}</th>
                        <th class="py-2">{{ __('tournaments::messages.fields.pts') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, idx) in rows" :key="idx">
                        <tr :class="row.team_id ? 'bg-brand-primary/5 font-semibold' : ''" class="border-b border-border-subtle">
                            <td class="py-1.5 pe-1"><input type="text" :name="`rows[${idx}][team_name]`" x-model="row.team_name" required class="w-32 rounded border border-border-default px-2 py-1"></td>
                            <td class="py-1.5 pe-1">
                                <select :name="`rows[${idx}][team_id]`" x-model="row.team_id" class="w-28 rounded border border-border-default px-1 py-1">
                                    <option value="">—</option>
                                    @foreach ($teams as $t)
                                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-1.5"><input type="number" min="0" :name="`rows[${idx}][played]`" x-model.number="row.played" class="w-12 rounded border border-border-default px-1 py-1 text-center"></td>
                            <td class="py-1.5"><input type="number" min="0" :name="`rows[${idx}][won]`" x-model.number="row.won" class="w-12 rounded border border-border-default px-1 py-1 text-center"></td>
                            <td class="py-1.5"><input type="number" min="0" :name="`rows[${idx}][drawn]`" x-model.number="row.drawn" class="w-12 rounded border border-border-default px-1 py-1 text-center"></td>
                            <td class="py-1.5"><input type="number" min="0" :name="`rows[${idx}][lost]`" x-model.number="row.lost" class="w-12 rounded border border-border-default px-1 py-1 text-center"></td>
                            <td class="py-1.5"><input type="number" min="0" :name="`rows[${idx}][goals_for]`" x-model.number="row.goals_for" class="w-12 rounded border border-border-default px-1 py-1 text-center"></td>
                            <td class="py-1.5"><input type="number" min="0" :name="`rows[${idx}][goals_against]`" x-model.number="row.goals_against" class="w-12 rounded border border-border-default px-1 py-1 text-center"></td>
                            <td class="py-1.5 text-center font-bold" x-text="(Number(row.won || 0) * 3) + Number(row.drawn || 0)"></td>
                            <td class="py-1.5"><button type="button" @click="removeRow(idx)" class="text-status-danger">{{ __('tournaments::messages.actions.remove') }}</button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div class="mt-3 flex justify-end">
            <x-ui::button type="submit" variant="primary" size="sm">{{ __('tournaments::messages.actions.save_standings') }}</x-ui::button>
        </div>
    </form>
  </div>
</x-ui::card>
