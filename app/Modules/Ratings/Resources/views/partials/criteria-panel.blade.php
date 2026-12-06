@props(['criteria', 'ratingSettings'])

<x-ui::card x-data="{ editOpen: false, editAction: '', editAr: '', editEn: '' }">
  <x-slot:header>
    <x-ui::section-title :title="__('ratings::messages.criteria.title')">
      <x-slot:actions>
        <x-ui::button type="button" variant="outline" size="sm" x-on:click="$dispatch('open-modal', 'new-criterion-modal')">
          {{ __('ratings::messages.criteria.new') }}
        </x-ui::button>
      </x-slot:actions>
    </x-ui::section-title>
  </x-slot:header>

  <div class="divide-y divide-divider">
    @foreach ($criteria as $criterion)
      <div class="flex items-center justify-between gap-2 py-2.5 first:pt-0">
        <div>
          <p class="text-[13.5px] font-semibold text-content">{{ $criterion->name }}</p>
          <p class="text-[11.5px] text-content-muted">
            {{ __('ratings::messages.criteria.range', ['min' => $criterion->min_score, 'max' => $criterion->max_score]) }}
          </p>
        </div>

        <div class="flex items-center gap-2">
          <button
            type="button"
            x-on:click="editOpen = true; editAction = '{{ route('criteria.update', $criterion) }}'; editAr = '{{ addslashes($criterion->name_ar) }}'; editEn = '{{ addslashes($criterion->name_en) }}'"
            class="text-[12.5px] font-semibold text-brand hover:underline"
          >
            {{ __('ratings::messages.criteria.edit') }}
          </button>

          <form method="POST" action="{{ route('criteria.archive', $criterion) }}">
            @csrf
            <button type="submit" class="text-[12.5px] font-medium text-content-muted hover:text-brand">
              {{ __('ratings::messages.criteria.archive') }}
            </button>
          </form>
        </div>
      </div>
    @endforeach
  </div>

  <div class="mt-4 space-y-1 border-t border-divider pt-3 text-[12px] text-content-muted">
    <p>{{ __('ratings::messages.criteria.cycle_label', ['day' => $ratingSettings['deadlineDay']]) }}</p>
    <p>{{ $ratingSettings['publishImmediately'] ? __('ratings::messages.criteria.visibility_immediate') : __('ratings::messages.criteria.visibility_manual') }}</p>
    <p>{{ $ratingSettings['showNote'] ? __('ratings::messages.criteria.note_shown') : __('ratings::messages.criteria.note_hidden') }}</p>
  </div>

  <x-ui::modal name="new-criterion-modal" :title="__('ratings::messages.criteria.new')">
    <form method="POST" action="{{ route('criteria.store') }}" class="space-y-4">
      @csrf
      <x-ui::field :label="__('ratings::messages.criteria.name_ar')" name="name_ar" required>
        <x-ui::input name="name_ar" required />
      </x-ui::field>
      <x-ui::field :label="__('ratings::messages.criteria.name_en')" name="name_en" required>
        <x-ui::input name="name_en" dir="ltr" required />
      </x-ui::field>
      <div class="grid grid-cols-2 gap-3">
        <x-ui::field :label="__('ratings::messages.criteria.min_score')" name="min_score">
          <x-ui::input type="number" name="min_score" dir="ltr" value="1" min="1" max="10" />
        </x-ui::field>
        <x-ui::field :label="__('ratings::messages.criteria.max_score')" name="max_score">
          <x-ui::input type="number" name="max_score" dir="ltr" value="10" min="1" max="20" />
        </x-ui::field>
      </div>
      <div class="flex justify-end gap-2">
        <x-ui::button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'new-criterion-modal')">{{ __('shared::ui.cancel') }}</x-ui::button>
        <x-ui::button type="submit" variant="primary">{{ __('shared::ui.save') }}</x-ui::button>
      </div>
    </form>
  </x-ui::modal>

  <div x-show="editOpen" x-cloak role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" x-on:click.self="editOpen = false">
    <div class="w-full max-w-md rounded-card border border-line bg-surface p-6 ea-shadow-popover">
      <h3 class="mb-4 font-heading text-[17px] font-extrabold text-content">{{ __('ratings::messages.criteria.edit') }}</h3>
      <form method="POST" :action="editAction" class="space-y-4">
        @csrf
        @method('PUT')
        <x-ui::field :label="__('ratings::messages.criteria.name_ar')" name="name_ar" required>
          <x-ui::input name="name_ar" x-model="editAr" required />
        </x-ui::field>
        <x-ui::field :label="__('ratings::messages.criteria.name_en')" name="name_en" required>
          <x-ui::input name="name_en" dir="ltr" x-model="editEn" required />
        </x-ui::field>
        <div class="flex justify-end gap-2">
          <x-ui::button type="button" variant="secondary" x-on:click="editOpen = false">{{ __('shared::ui.cancel') }}</x-ui::button>
          <x-ui::button type="submit" variant="primary">{{ __('shared::ui.save') }}</x-ui::button>
        </div>
      </form>
    </div>
  </div>
</x-ui::card>
