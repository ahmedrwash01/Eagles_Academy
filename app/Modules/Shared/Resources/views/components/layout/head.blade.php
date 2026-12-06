@props(['title' => null])

@php
  $pageTitle = $title
    ? $title . ' — ' . __('shared::navigation.brand')
    : __('shared::navigation.brand');
@endphp

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $pageTitle }}</title>
<link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

<script>
  (() => {
    const t = localStorage.getItem('ea-theme');
    document.documentElement.dataset.theme = (t === 'light' || t === 'dark') ? t : 'dark';
  })();
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
