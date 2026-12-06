<x-layout::app :title="__('access::messages.activity') . ' — ' . $target->name">
  <div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-content">{{ $target->name }} — {{ __('access::messages.activity') }}</h1>
        <p class="mt-1 text-sm text-content-secondary">{{ '@' . $target->username }}</p>
      </div>
      <a href="{{ route('users.index') }}" class="text-sm font-medium text-brand hover:underline">
        {{ __('access::messages.title') }}
      </a>
    </div>

    <div class="space-y-2 rounded-xl border border-line bg-surface p-4">
      @include('access::users.partials.activity-list')
      @if ($entries->hasPages())
        <div class="pt-3">{{ $entries->links() }}</div>
      @endif
    </div>
  </div>
</x-layout::app>
