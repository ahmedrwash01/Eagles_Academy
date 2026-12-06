@props(['code'])
@php
  $locale = app()->getLocale();
  $dir = $locale === 'ar' ? 'rtl' : 'ltr';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $code }} — {{ __("errors.{$code}.title") }}</title>
  @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-background p-6 text-content">
  <div class="w-full max-w-md rounded-card border border-line bg-surface p-8 text-center shadow-sm">
    <div class="mx-auto mb-4 inline-flex size-14 items-center justify-center rounded-full bg-brand-soft font-heading text-xl font-extrabold text-brand">
      {{ $code }}
    </div>
    <h1 class="font-heading text-xl font-extrabold text-content">{{ __("errors.{$code}.title") }}</h1>
    <p class="mt-2 text-sm text-content-secondary">{{ __("errors.{$code}.message") }}</p>
    <div class="mt-6">
      <a href="{{ url('/') }}" class="inline-flex h-10 items-center justify-center rounded-control bg-brand px-5 text-sm font-semibold text-on-brand hover:bg-brand-pressed">
        {{ __('errors.back_home') }}
      </a>
    </div>
  </div>
</body>
</html>
