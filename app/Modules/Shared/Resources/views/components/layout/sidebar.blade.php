@props([
  'groups' => [],
  'user' => null,
])

<aside
  x-data
  x-on:keydown.escape.window="$store.sidebar.close()"
  aria-label="{{ __('shared::navigation.menu') }}"
  class="fixed inset-y-0 start-0 z-50 flex flex-col bg-ink text-on-ink shadow-2xl transition-all duration-200 lg:translate-x-0"
  :class="[
    $store.sidebar.open ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full lg:translate-x-0 rtl:lg:translate-x-0',
    $store.sidebar.collapsed ? 'w-[260px] lg:w-[76px]' : 'w-[260px]'
  ]"
>
  {{-- Header / Brand + Collapse Toggle --}}
  <div class="flex items-center justify-between gap-2 px-4 py-4"
       :class="$store.sidebar.collapsed ? 'lg:flex-col lg:gap-3 lg:px-2' : 'px-5'">
    <a href="{{ route('dashboard.home') }}"
       class="flex min-w-0 items-center gap-3"
       :class="$store.sidebar.collapsed ? 'lg:justify-center' : ''">
      <x-ui::brand-logo size="md" />
      <div class="min-w-0" x-show="!$store.sidebar.collapsed" x-transition.opacity>
        <p class="truncate font-heading text-[15px] font-extrabold text-on-ink">
          {{ __('shared::navigation.brand') }}
        </p>
        <p class="truncate text-[11.5px] font-semibold text-on-ink-muted">
          {{ __('shared::navigation.panel') }}
        </p>
      </div>
    </a>

    {{-- Desktop Collapse / Expand Button --}}
    <button
      type="button"
      x-on:click="$store.sidebar.toggleCollapse()"
      class="hidden lg:flex size-8 shrink-0 items-center justify-center rounded-control text-on-ink-muted transition hover:bg-white/10 hover:text-on-ink cursor-pointer"
      :title="$store.sidebar.collapsed ? '{{ app()->getLocale() === 'ar' ? 'توسيع القائمة' : 'Expand sidebar' }}' : '{{ app()->getLocale() === 'ar' ? 'تصغير القائمة' : 'Collapse sidebar' }}'"
      aria-label="Toggle sidebar"
    >
      <x-lucide-chevrons-right
        class="size-4 transition-transform duration-200 ltr:rotate-180"
        x-bind:class="$store.sidebar.collapsed ? 'ltr:rotate-0 rtl:rotate-180' : ''"
      />
    </button>

    {{-- Mobile Close Button --}}
    <x-ui::icon-button
      variant="ink"
      size="sm"
      label="{{ __('shared::navigation.close_menu') }}"
      class="lg:hidden"
      x-on:click="$store.sidebar.close()"
    >
      <x-lucide-x class="size-4" />
    </x-ui::icon-button>
  </div>

  {{-- Navigation --}}
  <nav data-sidebar-nav class="flex-1 space-y-5 overflow-y-auto px-3 py-3">
    @foreach ($groups as $group)
      <div class="space-y-1">
        <p x-show="!$store.sidebar.collapsed"
           class="px-3 pb-1 text-[10.5px] font-bold tracking-wider text-on-ink-muted/75 uppercase">
          {{ $group['label'] }}
        </p>

        @foreach ($group['items'] as $item)
          <a
            href="{{ $item['url'] }}"
            title="{{ $item['label'] }}"
            @if ($item['active']) aria-current="page" @endif
            x-on:click="$store.sidebar.close()"
            @class([
              'relative flex items-center gap-2.5 rounded-control px-3 py-2.5 text-[13.5px] font-semibold transition-all duration-150',
              'bg-brand text-on-brand shadow-md shadow-brand/25' => $item['active'],
              'text-on-ink-soft hover:bg-white/[0.07] hover:text-on-ink' => ! $item['active'],
            ])
            :class="$store.sidebar.collapsed ? 'lg:justify-center lg:px-0' : 'justify-between'"
          >
            <span class="flex min-w-0 items-center gap-3">
              <x-dynamic-component :component="'lucide-' . $item['icon']" class="size-[18px] shrink-0" />
              <span class="truncate" x-show="!$store.sidebar.collapsed">{{ $item['label'] }}</span>
            </span>

            @if ($item['badge'] !== null)
              <span
                x-show="!$store.sidebar.collapsed"
                @class([
                  'rounded-full px-2 py-0.5 text-[11px] font-bold leading-none',
                  'bg-on-brand/20 text-on-brand' => $item['active'],
                  'bg-brand text-on-brand' => ! $item['active'],
                ])
              >
                {{ $item['badge'] }}
              </span>
              <span
                x-show="$store.sidebar.collapsed"
                class="hidden lg:block absolute top-2 end-2 size-2 rounded-full bg-brand ring-2 ring-ink"
              ></span>
            @endif
          </a>
        @endforeach
      </div>
    @endforeach
  </nav>

  {{-- User Card --}}
  @if ($user)
    <div class="p-3">
      <div
        class="flex items-center rounded-control bg-white/[0.05] transition-all"
        :class="$store.sidebar.collapsed ? 'lg:flex-col lg:gap-2 lg:px-1.5 lg:py-2.5 gap-3 px-3 py-2.5' : 'gap-3 px-3 py-2.5'"
      >
        <x-ui::avatar :initials="$user->initials()" tone="ink" size="md" />
        <div class="min-w-0 flex-1" x-show="!$store.sidebar.collapsed">
          <p class="truncate text-[13.5px] font-semibold text-on-ink">{{ $user->name }}</p>
          @if ($user->job_title)
            <p class="truncate text-[11.5px] text-on-ink-muted">{{ $user->job_title }}</p>
          @endif
        </div>
        <div class="flex items-center gap-1" :class="$store.sidebar.collapsed ? 'lg:flex-col' : ''">
          <a href="{{ route('account.password.edit') }}"
            title="{{ __('access::messages.change_password') }}"
            aria-label="{{ __('access::messages.change_password') }}"
            class="flex size-8 items-center justify-center rounded-control text-on-ink-muted transition hover:bg-white/10 hover:text-on-ink">
            <x-lucide-key-round class="size-4" />
          </a>
          <form method="POST" action="{{ route('auth.logout') }}">
            @csrf
            <button type="submit"
              title="{{ __('shared::navigation.logout') }}"
              aria-label="{{ __('shared::navigation.logout') }}"
              class="flex size-8 items-center justify-center rounded-control text-on-ink-muted transition hover:bg-white/10 hover:text-on-ink cursor-pointer">
              <x-lucide-log-out class="size-4 rtl-flip" />
            </button>
          </form>
        </div>
      </div>
    </div>
  @endif
</aside>
