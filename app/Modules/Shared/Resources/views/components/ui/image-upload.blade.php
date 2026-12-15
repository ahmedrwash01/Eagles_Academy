@props([
    'name' => 'image',
    'accept' => '.jpg,.jpeg,.png,.webp',
    'preview' => '',
    'buttonLabel' => null,
    'emptyLabel' => null,
])

@php
    $btnText = $buttonLabel ?? (app()->getLocale() === 'ar' ? 'اختيار صورة' : 'Choose image');
    $emptyText = $emptyLabel ?? (app()->getLocale() === 'ar' ? 'لم يتم اختيار ملف (JPG, PNG, WEBP)' : 'No file selected (JPG, PNG, WEBP)');
@endphp

<div
    x-data="{
        fileName: '',
        previewUrl: @js($preview),
        onFileChange(event) {
            const file = event.target.files?.[0];
            if (! file) return;
            this.fileName = file.name;
            const reader = new FileReader();
            reader.onload = (e) => { this.previewUrl = e.target?.result ?? ''; };
            reader.readAsDataURL(file);
        }
    }"
    class="rounded-control border border-line bg-surface px-3 py-3"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <label class="inline-flex cursor-pointer items-center gap-2 rounded-control bg-brand px-3.5 py-2 text-xs font-semibold text-white transition hover:opacity-90">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
            </svg>
            <span>{{ $btnText }}</span>
            <input
                type="file"
                name="{{ $name }}"
                accept="{{ $accept }}"
                class="sr-only"
                x-on:change="onFileChange($event)"
            >
        </label>
        <span class="text-xs text-content-muted" x-text="fileName || @js($emptyText)"></span>
    </div>

    <template x-if="previewUrl">
        <div class="mt-3 overflow-hidden rounded-control border border-line bg-surface-muted">
            <img :src="previewUrl" alt="Image preview" class="h-28 w-full object-cover">
        </div>
    </template>
</div>
