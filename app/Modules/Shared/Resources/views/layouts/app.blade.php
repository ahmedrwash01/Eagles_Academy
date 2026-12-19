@php
  $locale = app()->getLocale();
  $direction = $dir ?? ($locale === 'ar' ? 'rtl' : 'ltr');
  $hasSidebar = auth()->check();
@endphp

<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
  <x-layout::head :title="$title ?? null" />
</head>
<body class="bg-background text-content antialiased overflow-x-hidden">
  <div x-data class="min-h-screen">
    @if ($hasSidebar)
      <div
        x-show="$store.sidebar.open"
        x-cloak
        x-transition.opacity
        x-on:click="$store.sidebar.close()"
        class="fixed inset-0 z-40 bg-black/50 lg:hidden"
      ></div>

      <x-layout::sidebar :groups="$sidebarGroups ?? []" :user="$sidebarUser ?? null" />
    @endif

    <div
      class="flex min-h-screen min-w-0 flex-col transition-[padding] duration-200"
      @if ($hasSidebar)
        :class="$store.sidebar.collapsed ? 'lg:ps-[76px]' : 'lg:ps-[260px]'"
      @endif
    >
      <x-layout::topbar />

      <main class="flex-1 min-w-0 p-3 sm:p-6 lg:p-8">
        {{ $slot }}
      </main>
    </div>
  </div>

  <x-ui::toast />
</body>
</html>
