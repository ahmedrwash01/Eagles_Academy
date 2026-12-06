@props([
  'items' => [],
  'active' => null,
])

<x-ui::tabs :items="$items" :active="$active" {{ $attributes }}>
  {{ $slot }}
</x-ui::tabs>
