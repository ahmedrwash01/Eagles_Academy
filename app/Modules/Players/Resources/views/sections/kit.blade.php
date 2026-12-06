@use('App\Modules\Shared\Support\Format')

<x-ui::card>
  <x-slot:header>
    <x-ui::section-title :title="__('players::profile.kit.title')">
      <x-slot:actions>
        <div class="flex items-center gap-1.5">
          @if ($player->kit_size)
            <x-ui::badge variant="neutral">{{ __('players::profile.kit.size', ['size' => $player->kit_size]) }}</x-ui::badge>
          @endif
          @if ($player->jersey_number)
            <x-ui::badge variant="dark">{{ __('players::profile.kit.jersey', ['number' => $player->jersey_number]) }}</x-ui::badge>
          @endif
        </div>
      </x-slot:actions>
    </x-ui::section-title>
  </x-slot:header>

  @if ($deliveries->isEmpty())
    <p class="py-6 text-center text-[13.5px] text-content-muted">
      {{ __('players::profile.kit.empty') }}
    </p>
  @else
    <div class="divide-y divide-divider">
      @foreach ($deliveries as $delivery)
        <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
          <div class="min-w-0 space-y-0.5">
            <p class="text-[13.5px] font-semibold text-content">
              {{ __("players::profile.kit.items.{$delivery->item->value}") }}
            </p>
            <p class="text-[12px] text-content-muted">
              @if ($delivery->delivered_at)
                {{ Format::date($delivery->delivered_at, 'j M Y') }}
              @elseif ($delivery->available_from)
                {{ __('players::profile.kit.available_from', ['date' => Format::date($delivery->available_from, 'j M Y')]) }}
              @else
                {{ __('players::messages.kit.not_received') }}
              @endif
            </p>
          </div>

          <div class="flex items-center gap-2">
            <x-ui::badge :variant="$delivery->delivered_at ? 'success' : 'soft-red'">
              {{ $delivery->delivered_at ? __('players::messages.kit.received') : __('players::messages.kit.not_received') }}
            </x-ui::badge>

            <form method="POST" action="{{ route('players.kit.update', [$player, $delivery]) }}">
              @csrf
              @method('PATCH')
              <input type="hidden" name="delivered" value="{{ $delivery->delivered_at ? '0' : '1' }}">
              <x-ui::button type="submit" variant="outline" size="sm">
                {{ $delivery->delivered_at ? __('players::profile.kit.undo') : __('players::profile.kit.mark_received') }}
              </x-ui::button>
            </form>
          </div>
        </div>
      @endforeach
    </div>
  @endif
</x-ui::card>
