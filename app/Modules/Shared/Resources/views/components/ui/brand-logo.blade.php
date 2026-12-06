@props([
  'size' => 'md',
])

@php
  $logoPath = (string) config('academy.logo_path', 'images/logo.png');
  $hasLogo = is_file(public_path($logoPath));
  $sizes = [
    'md' => 'size-10 rounded-control',
    'lg' => 'size-14 rounded-card',
  ];
@endphp

<div {{ $attributes->class('inline-flex shrink-0 items-center justify-center overflow-hidden bg-brand text-on-brand ' . ($sizes[$size] ?? $sizes['md'])) }}>
  @if ($hasLogo)
    <img src="{{ asset($logoPath) }}" alt="{{ __('shared::navigation.brand') }}" class="size-full object-cover">
  @else
    <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="size-4/5" aria-hidden="true">
      <path d="M20 3L6 8.5V19C6 27.6 11.9 35.1 20 37.5C28.1 35.1 34 27.6 34 19V8.5L20 3Z" fill="currentColor" fill-opacity="0.16" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
      <path d="M12.5 16.5C14.8 13.8 17.5 12.6 20 12.6C22.5 12.6 25.2 13.8 27.5 16.5L23.5 18.8L25.5 23.2L20 20.5L14.5 23.2L16.5 18.8L12.5 16.5Z" fill="currentColor"/>
      <circle cx="20" cy="27.5" r="2.2" fill="currentColor"/>
    </svg>
  @endif
</div>
