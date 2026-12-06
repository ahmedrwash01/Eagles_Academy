@props(['title' => null])

@php
  $locale = app()->getLocale();
  $direction = $dir ?? ($locale === 'ar' ? 'rtl' : 'ltr');
@endphp

<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
  <x-layout::head :title="$title" />
</head>
<body class="bg-background text-content antialiased">
  <div class="flex min-h-screen flex-col justify-between px-4 py-6 sm:px-6">
    <header class="mx-auto flex w-full max-w-md items-center justify-end gap-2">
      <form method="POST" action="{{ route('shared.locale.switch') }}">
        @csrf
        <input type="hidden" name="locale" value="{{ $locale === 'ar' ? 'en' : 'ar' }}">
        <x-ui::button type="submit" variant="outline" size="sm">
          <x-lucide-globe class="size-4" />
          <span>{{ $locale === 'ar' ? __('shared::navigation.switch_to_en') : __('shared::navigation.switch_to_ar') }}</span>
        </x-ui::button>
      </form>

      <x-ui::icon-button
        x-data
        variant="outline"
        size="sm"
        label="{{ __('shared::navigation.toggle_theme') }}"
        x-on:click="$store.theme.toggle()"
      >
        <x-lucide-sun class="hidden size-4 dark:block" />
        <x-lucide-moon class="block size-4 dark:hidden" />
      </x-ui::icon-button>
    </header>

    <main class="mx-auto my-8 w-full max-w-md">
      {{ $slot }}
    </main>

    <footer class="mx-auto w-full max-w-md text-center text-[12.5px] text-content-muted">
      {{ __('shared::navigation.brand') }} · {{ __('shared::navigation.panel') }}
    </footer>
  </div>

  <x-ui::toast />
</body>
</html>
