@props(['paginator'])

@if ($paginator->total() > 0)
  @php
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
    $start = max(1, $currentPage - 2);
    $end = min($lastPage, $currentPage + 2);
  @endphp

  <div {{ $attributes->class('flex flex-wrap items-center justify-between gap-4 text-[13px]') }}>
    <p class="text-content-muted">
      {{ __('shared::ui.pagination_summary', [
        'from' => $paginator->firstItem() ?? 0,
        'to' => $paginator->lastItem() ?? 0,
        'total' => $paginator->total(),
      ]) }}
    </p>

    @if ($paginator->hasPages())
      <nav aria-label="Pagination" class="flex items-center gap-1.5">
        @if ($paginator->onFirstPage())
          <span class="inline-flex size-9 items-center justify-center rounded-control border border-line bg-surface-muted text-content-hint">
            <x-lucide-chevron-left class="size-4 rtl-flip" />
          </span>
        @else
          <a
            href="{{ $paginator->previousPageUrl() }}"
            aria-label="{{ __('shared::ui.previous_page') }}"
            class="inline-flex size-9 items-center justify-center rounded-control border border-line-strong bg-surface text-content-secondary hover:bg-surface-muted"
          >
            <x-lucide-chevron-left class="size-4 rtl-flip" />
          </a>
        @endif

        @for ($page = $start; $page <= $end; $page++)
          @if ($page === $currentPage)
            <span class="inline-flex h-9 min-w-9 items-center justify-center rounded-control bg-brand px-2.5 font-semibold text-on-brand">
              {{ $page }}
            </span>
          @else
            <a
              href="{{ $paginator->url($page) }}"
              class="inline-flex h-9 min-w-9 items-center justify-center rounded-control border border-line-strong bg-surface px-2.5 font-semibold text-content-secondary hover:bg-surface-muted"
            >
              {{ $page }}
            </a>
          @endif
        @endfor

        @if ($paginator->hasMorePages())
          <a
            href="{{ $paginator->nextPageUrl() }}"
            aria-label="{{ __('shared::ui.next_page') }}"
            class="inline-flex size-9 items-center justify-center rounded-control border border-line-strong bg-surface text-content-secondary hover:bg-surface-muted"
          >
            <x-lucide-chevron-right class="size-4 rtl-flip" />
          </a>
        @else
          <span class="inline-flex size-9 items-center justify-center rounded-control border border-line bg-surface-muted text-content-hint">
            <x-lucide-chevron-right class="size-4 rtl-flip" />
          </span>
        @endif
      </nav>
    @endif
  </div>
@endif
