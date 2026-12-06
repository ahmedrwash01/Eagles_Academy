<x-ui::card>
  <x-slot:header>
    <h2 class="font-heading text-[17px] font-extrabold text-content">{{ __('players::messages.fields.section_certificate') }}</h2>
  </x-slot:header>

  <div class="grid gap-4 md:grid-cols-2">
    <x-ui::field
      :label="__('players::messages.fields.health_certificate')"
      for="health_certificate"
      :error="$errors->first('health_certificate')"
      :required="$player === null && $certificateRequired"
    >
      <input
        id="health_certificate"
        name="health_certificate"
        type="file"
        accept="image/jpeg,image/png,image/webp"
        class="block w-full rounded-control border border-line-strong bg-surface px-3.5 py-2 text-[13.5px] text-content file:me-3 file:rounded-lg file:border-0 file:bg-surface-muted file:px-3 file:py-1 file:text-[13px] file:font-semibold file:text-content"
      >
    </x-ui::field>

    <x-ui::field
      :label="__('players::messages.fields.health_certificate_expires_on')"
      for="health_certificate_expires_on"
      :error="$errors->first('health_certificate_expires_on')"
    >
      <x-ui::input
        id="health_certificate_expires_on"
        name="health_certificate_expires_on"
        type="date"
        :value="old('health_certificate_expires_on', $player?->health_certificate_expires_on?->format('Y-m-d'))"
        :invalid="$errors->has('health_certificate_expires_on')"
      />
    </x-ui::field>
  </div>
</x-ui::card>
