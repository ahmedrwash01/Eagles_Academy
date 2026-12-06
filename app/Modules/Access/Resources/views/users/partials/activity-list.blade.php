@forelse ($entries as $entry)
  @php $url = $links->resolve($entry, auth()->user()); @endphp
  <div class="rounded-lg border border-line bg-surface-muted p-3 text-xs">
    <div class="font-medium text-content">
      @if ($url !== null)
        <a href="{{ $url }}" class="text-brand hover:underline">
          {{ __('activity::messages.actions.'.$entry->action, $entry->params) }}
        </a>
      @else
        {{ __('activity::messages.actions.'.$entry->action, $entry->params) }}
      @endif
    </div>
    <div class="mt-1 text-content-muted">{{ $entry->occurred_at?->format('Y-m-d H:i') }}</div>
  </div>
@empty
  <div class="py-6 text-center text-sm text-content-muted">{{ __('access::messages.no_activity') }}</div>
@endforelse
