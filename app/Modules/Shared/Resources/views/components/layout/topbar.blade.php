@php
  $locale = app()->getLocale();
@endphp

<header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-line bg-surface/95 px-4 backdrop-blur sm:px-6">
  <div class="flex items-center gap-3">
    <x-ui::icon-button
      x-data
      variant="outline"
      size="sm"
      label="{{ __('shared::navigation.menu') }}"
      class="lg:hidden"
      x-on:click="$store.sidebar.show()"
    >
      <x-lucide-menu class="size-4.5" />
    </x-ui::icon-button>
  </div>

  <div class="ms-auto flex items-center gap-2">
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

    @auth
      @if (auth()->user()->is_owner)
        @php
          $activeBranches = \App\Modules\Academy\Models\Branch::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
          $activeBranchId = app(\App\Modules\Academy\Services\CurrentBranch::class)->id();
        @endphp
        @if ($activeBranches->count() > 1)
          <form method="POST" action="{{ route('branch.switch') }}">
            @csrf
            <select name="branch_id" onchange="this.form.submit()" aria-label="{{ __('settings::messages.switch_branch') }}"
              class="h-8 rounded-control border border-line bg-surface px-2.5 text-xs font-medium text-content focus:border-brand focus-visible:outline-none">
              @foreach ($activeBranches as $b)
                <option value="{{ $b->id }}" @selected($b->id === $activeBranchId)>{{ $b->name }}</option>
              @endforeach
            </select>
          </form>
        @endif
      @endif
    @endauth
  </div>
</header>
