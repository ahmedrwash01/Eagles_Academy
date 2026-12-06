@props(['selected', 'statuses', 'whatsappUrl'])

@if ($selected === null)
    <x-ui::card>
        <p class="py-12 text-center text-sm text-text-secondary">{{ __('complaints::messages.meta.select_prompt') }}</p>
    </x-ui::card>
@else
    <x-ui::card>
        <div class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-subtle pb-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-bold text-text-muted">{{ $selected->reference }}</span>
                        <x-ui::badge variant="info">{{ $selected->type->label() }}</x-ui::badge>
                        @if ($selected->category)
                            <x-ui::badge variant="neutral">{{ $selected->category->name }}</x-ui::badge>
                        @endif
                        <x-ui::badge variant="neutral">{{ $selected->source->label() }}</x-ui::badge>
                    </div>
                    <h2 class="mt-1 text-base font-bold text-text-primary">{{ $selected->subject }}</h2>
                    <p class="text-xs text-text-secondary">
                        {{ $selected->guardian?->name ?? __('complaints::messages.meta.no_guardian') }}
                        @if ($selected->guardian?->phone)
                            · <span dir="ltr">{{ $selected->guardian->phone }}</span>
                        @endif
                        @if ($selected->player)
                            · {{ $selected->player->name }}
                        @endif
                    </p>
                </div>

                @if ($whatsappUrl)
                    <x-ui::button variant="secondary" size="sm" :href="$whatsappUrl" target="_blank" rel="noopener noreferrer">
                        {{ __('complaints::messages.actions.whatsapp') }}
                    </x-ui::button>
                @endif
            </div>

            <div class="rounded-lg bg-surface-elevated p-3 text-sm text-text-primary">
                {!! \App\Modules\Shared\Support\Format::nl2br($selected->body) !!}
            </div>

            <form method="POST" action="{{ route('content.complaints.status', $selected) }}" class="flex items-center gap-2">
                @csrf
                @method('PATCH')
                <select name="status" class="rounded-lg border border-border-default bg-surface-base px-3 py-1.5 text-sm text-text-primary">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($selected->status === $status)>
                            {{ __('complaints::messages.statuses.'.$status->value) }}
                        </option>
                    @endforeach
                </select>
                <x-ui::button type="submit" variant="secondary" size="sm">{{ __('complaints::messages.actions.update_status') }}</x-ui::button>
            </form>

            <div class="border-t border-border-subtle pt-3 space-y-2">
                <h3 class="text-xs font-bold uppercase text-text-muted">{{ __('complaints::messages.meta.replies') }}</h3>
                @forelse ($selected->replies as $reply)
                    <div class="rounded-lg border border-border-subtle p-3 text-sm">
                        <div class="mb-1 flex items-center justify-between text-xs text-text-muted">
                            <span class="font-semibold text-text-primary">{{ $reply->author?->name ?? 'System' }}</span>
                            <span>{{ $reply->created_at?->format('Y-m-d H:i') }}</span>
                        </div>
                        <p class="text-text-primary">{!! \App\Modules\Shared\Support\Format::nl2br($reply->body) !!}</p>
                    </div>
                @empty
                    <p class="text-xs text-text-muted">{{ __('complaints::messages.meta.no_replies') }}</p>
                @endforelse
            </div>

            @include('complaints::partials.reply-form', ['selected' => $selected, 'statuses' => $statuses])
        </div>
    </x-ui::card>
@endif
