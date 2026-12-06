@props(['title' => null])

@include('shared::layouts.app', [
  'title' => $title,
  'slot' => $slot,
])
