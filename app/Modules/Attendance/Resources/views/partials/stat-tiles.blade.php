@use('App\Modules\Shared\Support\Format')
@props(['attendanceSummary', 'ratingProgress'])

<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
  <x-ui::stat-card
    tone="ink"
    :label="__('attendance::messages.tiles.rate_title')"
    :value="$attendanceSummary['rate'] !== null ? $attendanceSummary['rate'].'%' : '—'"
    :meta="__('attendance::messages.tiles.rate_sub')"
  />

  <x-ui::stat-card
    :label="__('attendance::messages.tiles.absences_title')"
    :value="Format::number($attendanceSummary['totalAbsences'])"
    :meta="__('attendance::messages.tiles.absences_sub', ['excused' => $attendanceSummary['excused'], 'absent' => $attendanceSummary['absent']])"
  />

  <x-ui::stat-card
    tone="accent"
    :label="__('attendance::messages.tiles.unrecorded_title')"
    :value="Format::number($attendanceSummary['unrecordedCount'])"
    :meta="__('attendance::messages.tiles.unrecorded_sub')"
  />

  <x-ui::stat-card
    :label="__('attendance::messages.tiles.ratings_title')"
    :value="$ratingProgress['ratedCount'].' / '.$ratingProgress['expectedCount']"
    :meta="__('attendance::messages.tiles.ratings_sub', [
      'due' => $ratingProgress['dueCount'],
      'date' => Format::date($ratingProgress['deadline'], 'M j'),
    ])"
  />
</div>
