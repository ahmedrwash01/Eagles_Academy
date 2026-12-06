<x-ui::card>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-heading text-base font-extrabold text-content">{{ __('notifications::messages.log_card') }}</h2>
        <form method="GET" action="{{ route('notifications.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="kind" class="h-9 rounded-control border border-line bg-surface px-2.5 text-xs text-content focus:border-brand focus:outline-none">
                <option value="">All</option>
                <option value="manual" @selected($filters['kind'] === 'manual')>Manual</option>
                <option value="automatic" @selected($filters['kind'] === 'automatic')>Automatic</option>
            </select>
            <select name="status" class="h-9 rounded-control border border-line bg-surface px-2.5 text-xs text-content focus:border-brand focus:outline-none">
                <option value="">All</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('notifications::messages.fields.search_placeholder') }}" class="h-9 w-40 rounded-control border border-line bg-surface px-2.5 text-xs text-content focus:border-brand focus:outline-none">
            <x-ui::button type="submit" variant="outline" size="sm">{{ __('notifications::messages.actions.filter') }}</x-ui::button>
        </form>
    </div>

    <div class="space-y-2.5">
        @forelse ($logs as $row)
            @php
                $total = max(0, (int) $row->recipients_count);
                $read = (int) ($row->read_count ?? 0);
                $rate = $total > 0 ? (int) round(($read / $total) * 100) : 0;
                $aud = $row->audience_label;
            @endphp
            <a href="{{ route('notifications.show', $row) }}" class="block rounded-control border border-divider bg-surface p-3.5 transition hover:border-brand-border hover:bg-surface-muted/40">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <div class="flex items-center gap-2">
                            <x-ui::badge :variant="$row->status->badgeVariant()">{{ $row->status->label() }}</x-ui::badge>
                            <span class="text-xs text-content-muted">{{ $row->type->label() }}</span>
                        </div>
                        <div class="text-sm font-bold text-content">{{ $row->title }}</div>
                        <div class="text-xs text-content-secondary">
                            {{ __($aud['key'] ?? '', $aud['params'] ?? []) }}
                            · {{ $row->creator?->name ?? __('notifications::messages.log.automatic') }}
                            · {{ ($row->sent_at ?? $row->scheduled_at ?? $row->created_at)?->diffForHumans() }}
                        </div>
                    </div>
                    <div class="w-28 shrink-0 text-end">
                        <div class="text-xs font-semibold text-content">{{ $rate }}%</div>
                        <div class="mt-1.5 h-1.5 w-full rounded-full bg-surface-muted">
                            <div class="h-1.5 rounded-full bg-brand" style="width: {{ $rate }}%"></div>
                        </div>
                    </div>
                </div>
            </a>
        @empty
            <p class="py-8 text-center text-sm text-content-secondary">{{ __('notifications::messages.log.empty') }}</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
</x-ui::card>
