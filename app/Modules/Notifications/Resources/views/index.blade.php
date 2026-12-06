<x-layout::app :title="__('notifications::messages.page_title')">
    <x-ui::page-header :title="__('notifications::messages.page_title')" :subtitle="__('notifications::messages.page_subtitle')" />

    @if (session('status'))
        <x-ui::alert variant="success" class="mb-4">{{ session('status') }}</x-ui::alert>
    @endif
    @if (session('error'))
        <x-ui::alert variant="danger" class="mb-4">{{ session('error') }}</x-ui::alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-5 space-y-6">
            @include('notifications::partials.send-card')
            @include('notifications::partials.automatic-rules')
        </div>
        <div class="lg:col-span-7">
            @include('notifications::partials.log-table')
        </div>
    </div>
</x-layout::app>
