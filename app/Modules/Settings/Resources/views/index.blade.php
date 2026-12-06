<x-layout::app :title="__('settings::messages.title')">
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-content">{{ __('settings::messages.title') }}</h1>
      <p class="mt-1 text-sm text-content-secondary">{{ __('settings::messages.subtitle') }}</p>
    </div>

    @if (session('status'))
      <x-ui::alert variant="success">{{ session('status') }}</x-ui::alert>
    @endif
    @if ($errors->any())
      <x-ui::alert variant="danger-outline">{{ $errors->first() }}</x-ui::alert>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
      @include('settings::partials.academy')
      <div class="space-y-6">
        @include('settings::partials.payment-accounts')
        @include('settings::partials.app')
        @include('settings::partials.branches')
      </div>
    </div>
  </div>
</x-layout::app>
